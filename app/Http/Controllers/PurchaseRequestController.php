<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:submitted,approved,rejected,ordered,received'],
        ]);
        $search = trim($validated['search'] ?? '');
        $purchaseRequests = PurchaseRequest::query()
            ->withCount('items')
            ->with([
                'requester:id,name',
                'items:id,purchase_request_id,name,quantity,unit,estimated_unit_price',
                'purchaseOrder:id,purchase_request_id,supplier_id,order_number,status',
                'purchaseOrder.supplier:id,name',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('request_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when(isset($validated['status']), fn (Builder $query) => $query->where('status', $validated['status']))
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $statusCounts = PurchaseRequest::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('purchase-requests.index', [
            'purchaseRequests' => $purchaseRequests,
            'search' => $search,
            'status' => $validated['status'] ?? '',
            'statusCounts' => $statusCounts,
        ]);
    }

    public function create(): View
    {
        return view('purchase-requests.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'purpose' => ['required', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*' => ['required', 'array:name,description,quantity,unit,estimated_unit_price'],
            'items.*.name' => ['required', 'string', 'max:180'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999999'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.estimated_unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
        ]);

        $purchaseRequest = DB::transaction(function () use ($request, $validated): PurchaseRequest {
            $purchaseRequest = PurchaseRequest::query()->create([
                'request_number' => 'PR-'.Str::upper((string) Str::ulid()),
                'title' => $validated['title'],
                'purpose' => $validated['purpose'],
                'status' => 'submitted',
                'requested_by' => $request->user()->id,
            ]);

            $purchaseRequest->items()->createMany($validated['items']);
            $purchaseRequest->events()->create([
                'performed_by' => $request->user()->id,
                'event' => 'submitted',
                'status' => 'submitted',
            ]);

            return $purchaseRequest;
        });

        return redirect()
            ->route('purchase-requests.show', $purchaseRequest)
            ->with('status', 'Purchase request submitted for review.');
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        $purchaseRequest->load([
            'requester:id,name',
            'reviewer:id,name',
            'items',
            'purchaseOrder.supplier',
            'purchaseOrder.items',
            'events' => fn (HasMany $events) => $events->with('performedBy:id,name')->latest(),
        ]);

        return view('purchase-requests.show', [
            'purchaseRequest' => $purchaseRequest,
            'suppliers' => auth()->user()->can('manage-procurement')
                ? Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function review(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $purchaseRequest, $validated): void {
            $purchaseRequest = PurchaseRequest::query()->lockForUpdate()->findOrFail($purchaseRequest->id);

            if ($purchaseRequest->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'decision' => 'Only submitted purchase requests can be reviewed.',
                ]);
            }

            if ((int) $purchaseRequest->requested_by === (int) $request->user()->id) {
                throw ValidationException::withMessages([
                    'decision' => 'You cannot review your own purchase request.',
                ]);
            }

            $previousStatus = $purchaseRequest->status;
            $purchaseRequest->update([
                'status' => $validated['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);
            $purchaseRequest->events()->create([
                'performed_by' => $request->user()->id,
                'event' => $validated['decision'],
                'previous_status' => $previousStatus,
                'status' => $validated['decision'],
                'notes' => $validated['review_notes'] ?? null,
            ]);
        });

        return back()->with('status', 'Purchase request '.$validated['decision'].'.');
    }

    public function createPurchaseOrder(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $purchaseRequest->loadMissing('items:id,purchase_request_id,name,description,quantity,unit');
        $purchaseItemIds = $purchaseRequest->items->modelKeys();
        if ($purchaseItemIds === []) {
            throw ValidationException::withMessages([
                'unit_prices' => 'A purchase order requires at least one requested item.',
            ]);
        }

        $rules = [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'expected_delivery_at' => ['nullable', 'date', 'after_or_equal:today'],
            'tracking_reference' => ['nullable', 'string', 'max:120'],
            'unit_prices' => ['required', 'array:'.implode(',', $purchaseItemIds)],
        ];

        foreach ($purchaseItemIds as $itemId) {
            $rules['unit_prices.'.$itemId] = ['required', 'numeric', 'gt:0', 'max:999999.99', 'decimal:0,2'];
        }

        $validated = $request->validate($rules, [
            'unit_prices.array' => 'Provide a unit price for each requested item.',
        ]);

        $purchaseOrder = DB::transaction(function () use ($request, $purchaseRequest, $validated): PurchaseOrder {
            $purchaseRequest = PurchaseRequest::query()->lockForUpdate()->with('items')->findOrFail($purchaseRequest->id);

            if ($purchaseRequest->status !== 'approved' || $purchaseRequest->purchaseOrder()->exists()) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'A purchase order can only be created once for an approved request.',
                ]);
            }

            $supplier = Supplier::query()
                ->whereKey($validated['supplier_id'])
                ->where('is_active', true)
                ->first();

            if ($supplier === null) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Select an active supplier.',
                ]);
            }

            $totalCents = 0;
            $purchaseOrder = $purchaseRequest->purchaseOrder()->create([
                'supplier_id' => $supplier->id,
                'order_number' => 'PO-'.Str::upper((string) Str::ulid()),
                'status' => 'ordered',
                'expected_delivery_at' => $validated['expected_delivery_at'] ?? null,
                'ordered_at' => now(),
                'tracking_reference' => $validated['tracking_reference'] ?? null,
                'created_by' => $request->user()->id,
                'total_amount' => '0.00',
            ]);

            foreach ($purchaseRequest->items as $item) {
                $price = number_format((float) $validated['unit_prices'][$item->id], 2, '.', '');
                [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '00');
                $unitPriceCents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
                $lineTotalCents = $unitPriceCents * $item->quantity;
                $maximumOrderCents = 99_999_999_999_999;

                if ($totalCents > $maximumOrderCents - $lineTotalCents) {
                    throw ValidationException::withMessages([
                        'unit_prices' => 'The purchase order total exceeds the supported amount.',
                    ]);
                }

                $totalCents += $lineTotalCents;

                $purchaseOrder->items()->create([
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => $price,
                ]);
            }

            $totalAmount = intdiv($totalCents, 100).'.'.str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT);
            $purchaseOrder->update(['total_amount' => $totalAmount]);

            $purchaseRequest->update(['status' => 'ordered']);
            $purchaseRequest->events()->create([
                'performed_by' => $request->user()->id,
                'event' => 'purchase_order_created',
                'previous_status' => 'approved',
                'status' => 'ordered',
                'notes' => $purchaseOrder->order_number,
            ]);

            return $purchaseOrder;
        });

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('status', 'Purchase order created.');
    }
}
