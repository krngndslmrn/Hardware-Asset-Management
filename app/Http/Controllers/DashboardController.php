<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignmentHistory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceEvent;
use App\Models\MaintenanceRequest;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestEvent;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');
        $assets = Asset::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('assigned_to', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->limit($search === '' ? 5 : 8)
            ->get(['id', 'name', 'asset_type', 'serial_number', 'status', 'assigned_to', 'department']);
        $inventoryItems = InventoryItem::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'sku', 'category']);
        $purchaseRequestSearchResults = $search === ''
            ? collect()
            : PurchaseRequest::query()
                ->where(function (Builder $query) use ($search): void {
                    $query->where('request_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                })
                ->latest()
                ->limit(8)
                ->get(['id', 'request_number', 'title', 'status']);
        $maintenanceSearchResults = $search === ''
            ? collect()
            : MaintenanceRequest::query()
                ->with('asset:id,name')
                ->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('issue_description', 'like', "%{$search}%")
                        ->orWhereHas('asset', fn (Builder $assets) => $assets
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('serial_number', 'like', "%{$search}%"));
                })
                ->latest()
                ->limit(8)
                ->get(['id', 'asset_id', 'title', 'status']);
        $categoryCounts = InventoryItem::query()
            ->where('is_active', true)
            ->selectRaw("COALESCE(NULLIF(category, ''), 'Uncategorized') AS category")
            ->selectRaw('COUNT(*) AS item_count')
            ->groupByRaw("COALESCE(NULLIF(category, ''), 'Uncategorized')")
            ->orderByDesc('item_count')
            ->orderBy('category')
            ->get()
            ->map(fn (InventoryItem $category): array => [
                'category' => $category->category,
                'item_count' => (int) $category->item_count,
            ]);

        if ($categoryCounts->count() > 6) {
            $otherCategoryCount = (int) $categoryCounts->skip(5)->sum('item_count');
            $categoryCounts = $categoryCounts->take(5)->push([
                'category' => 'Other categories',
                'item_count' => $otherCategoryCount,
            ]);
        }

        $totalCategoryItems = (int) $categoryCounts->sum('item_count');
        $maximumCategoryItems = max(1, (int) $categoryCounts->max('item_count'));
        $inventoryOverviewChart = $categoryCounts->map(fn (array $category): array => [
            ...$category,
            'percentage' => $totalCategoryItems === 0
                ? 0
                : (int) round($category['item_count'] / $totalCategoryItems * 100),
            'bar_width' => (int) round($category['item_count'] / $maximumCategoryItems * 100),
        ]);
        $recentAssetActivities = AssetAssignmentHistory::query()
            ->with(['asset:id,name', 'performedBy:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (AssetAssignmentHistory $history): array => [
                'title' => match ($history->event) {
                    'assigned' => 'Asset assigned',
                    'returned' => 'Asset returned',
                    'status_updated' => 'Asset status updated',
                    'condition_updated' => 'Asset condition updated',
                    default => 'Asset activity recorded',
                },
                'description' => $history->asset->name,
                'actor' => $history->performedBy?->name ?? 'Former user',
                'occurred_at' => $history->created_at,
                'url' => route('assets.show', $history->asset),
                'type' => 'asset',
                'status' => $history->status,
            ]);
        $recentInventoryActivities = InventoryMovement::query()
            ->with(['item:id,name,unit', 'warehouse:id,name', 'performedBy:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (InventoryMovement $movement): array => [
                'title' => $movement->type === 'in' ? 'Stock received' : 'Stock issued',
                'description' => number_format($movement->quantity).' '.$movement->item->unit.' '.$movement->item->name.' · '.$movement->warehouse->name,
                'actor' => $movement->performedBy?->name ?? 'Former user',
                'occurred_at' => $movement->created_at,
                'url' => route('inventory.index'),
                'type' => 'inventory',
                'status' => $movement->type === 'in' ? 'Stock in' : 'Stock out',
            ]);
        $recentPurchaseActivities = PurchaseRequestEvent::query()
            ->with(['purchaseRequest:id,request_number,title', 'performedBy:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (PurchaseRequestEvent $event): array => [
                'title' => match ($event->event) {
                    'submitted' => 'Purchase request submitted',
                    'approved' => 'Purchase request approved',
                    'rejected' => 'Purchase request rejected',
                    'purchase_order_created' => 'Purchase order created',
                    'received' => 'Purchase order received',
                    default => 'Purchase request updated',
                },
                'description' => $event->purchaseRequest->request_number.' · '.$event->purchaseRequest->title,
                'actor' => $event->performedBy?->name ?? 'Former user',
                'occurred_at' => $event->created_at,
                'url' => route('purchase-requests.show', $event->purchaseRequest),
                'type' => 'procurement',
                'status' => $event->status,
            ]);
        $recentMaintenanceActivities = MaintenanceEvent::query()
            ->with(['maintenanceRequest:id,title,asset_id', 'maintenanceRequest.asset:id,name', 'performedBy:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (MaintenanceEvent $event): array => [
                'title' => match ($event->event) {
                    'submitted' => 'Service request submitted',
                    'approved' => 'Service request approved',
                    'rejected' => 'Service request rejected',
                    'work_order_created' => 'Maintenance work order created',
                    'work_started' => 'Repair started',
                    'work_completed' => 'Repair completed',
                    'work_order_cancelled' => 'Work order cancelled',
                    default => 'Maintenance activity recorded',
                },
                'description' => $event->maintenanceRequest->title.' · '.$event->maintenanceRequest->asset->name,
                'actor' => $event->performedBy?->name ?? 'Former user',
                'occurred_at' => $event->created_at,
                'url' => route('maintenance-requests.show', $event->maintenanceRequest),
                'type' => 'maintenance',
                'status' => $event->status,
            ]);
        $recentActivities = $recentAssetActivities
            ->concat($recentInventoryActivities)
            ->concat($recentPurchaseActivities)
            ->concat($recentMaintenanceActivities)
            ->sortByDesc(fn (array $activity) => $activity['occurred_at'])
            ->take(8)
            ->values();
        $stockTotal = '(SELECT COALESCE(SUM(inventory_stocks.quantity), 0) FROM inventory_stocks WHERE inventory_stocks.inventory_item_id = inventory_items.id)';
        $pendingPurchaseRequestCount = PurchaseRequest::query()->where('status', 'submitted')->count();
        $pendingMaintenanceRequestCount = MaintenanceRequest::query()->where('status', 'submitted')->count();
        $now = now();
        $salesThisMonthQuery = Sale::query()
            ->where('is_legacy_stock_out', false)
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()]);
        $recentSales = Sale::query()
            ->where('is_legacy_stock_out', false)
            ->with(['item:id,name,sku,unit', 'warehouse:id,name'])
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();
        $inventoryDistribution = $this->donutSegments(
            $categoryCounts->map(fn (array $category): array => [
                'label' => $category['category'],
                'value' => $category['item_count'],
            ])->all(),
            ['#243b63', '#506b97', '#7188ad', '#98a9c5', '#bcc8d9', '#dce3ed'],
        );
        $categoryStockLevels = InventoryItem::query()
            ->leftJoin('inventory_stocks', 'inventory_stocks.inventory_item_id', '=', 'inventory_items.id')
            ->where('inventory_items.is_active', true)
            ->selectRaw("COALESCE(NULLIF(inventory_items.category, ''), 'Uncategorized') AS category")
            ->selectRaw('COUNT(DISTINCT inventory_items.id) AS item_count')
            ->selectRaw('COALESCE(SUM(inventory_stocks.quantity), 0) AS stock_quantity')
            ->groupByRaw("COALESCE(NULLIF(inventory_items.category, ''), 'Uncategorized')")
            ->orderByDesc('stock_quantity')
            ->orderBy('category')
            ->get()
            ->map(fn (object $category): array => [
                'category' => $category->category,
                'item_count' => (int) $category->item_count,
                'stock_quantity' => (int) $category->stock_quantity,
            ]);

        if ($categoryStockLevels->count() > 6) {
            $categoryStockLevels = $categoryStockLevels->take(5)->push([
                'category' => 'Other categories',
                'item_count' => (int) $categoryStockLevels->skip(5)->sum('item_count'),
                'stock_quantity' => (int) $categoryStockLevels->skip(5)->sum('stock_quantity'),
            ]);
        }

        $maximumCategoryStock = max(1, (int) $categoryStockLevels->max('stock_quantity'));
        $categoryStockLevels = $categoryStockLevels->map(fn (array $category): array => [
            ...$category,
            'bar_width' => (int) round($category['stock_quantity'] / $maximumCategoryStock * 100),
        ]);
        $purchaseRequestStatuses = PurchaseRequest::query()
            ->select('status')
            ->selectRaw('COUNT(*) AS request_count')
            ->groupBy('status')
            ->get()
            ->keyBy('status');
        $purchaseStatusChart = $this->donutSegments([
            ['label' => 'Pending', 'value' => (int) ($purchaseRequestStatuses['submitted']?->request_count ?? 0)],
            ['label' => 'Approved', 'value' => (int) ($purchaseRequestStatuses['approved']?->request_count ?? 0)],
            ['label' => 'Ordered', 'value' => (int) ($purchaseRequestStatuses['ordered']?->request_count ?? 0)],
            ['label' => 'Received', 'value' => (int) ($purchaseRequestStatuses['received']?->request_count ?? 0)],
            ['label' => 'Rejected', 'value' => (int) ($purchaseRequestStatuses['rejected']?->request_count ?? 0)],
        ], ['#243b63', '#647da6', '#8297b8', '#4b8b7b', '#c2cbd8']);
        $activityTrend = $this->inventoryActivityTrend();

        return view('dashboard', [
            'greeting' => match (true) {
                now()->hour < 12 => 'Good morning',
                now()->hour < 18 => 'Good afternoon',
                default => 'Good evening',
            },
            'userName' => $request->user()->name,
            'today' => now()->format('l, F j'),
            'search' => $search,
            'assets' => $assets,
            'inventoryItems' => $inventoryItems,
            'purchaseRequestSearchResults' => $purchaseRequestSearchResults,
            'maintenanceSearchResults' => $maintenanceSearchResults,
            'inventoryOverviewChart' => $inventoryOverviewChart,
            'inventoryDistribution' => $inventoryDistribution,
            'categoryStockLevels' => $categoryStockLevels,
            'inventoryActivityTrend' => $activityTrend,
            'purchaseStatusChart' => $purchaseStatusChart,
            'purchaseRequestTotal' => $purchaseStatusChart->sum('value'),
            'salesThisMonthCount' => (clone $salesThisMonthQuery)->count(),
            'salesThisMonthTotal' => (float) (clone $salesThisMonthQuery)->sum('total_amount'),
            'recentSales' => $recentSales,
            'totalMaterials' => InventoryItem::query()->where('is_active', true)->count(),
            'totalEquipment' => Asset::query()->count(),
            'pendingPurchaseRequestCount' => $pendingPurchaseRequestCount,
            'pendingApprovalsCount' => $pendingPurchaseRequestCount + $pendingMaintenanceRequestCount,
            'lowStockItems' => InventoryItem::query()
                ->where('is_active', true)
                ->whereRaw("{$stockTotal} > 0")
                ->whereRaw("{$stockTotal} <= inventory_items.reorder_level")
                ->count(),
            'recentActivities' => $recentActivities,
        ]);
    }

    /**
     * @param  list<array{label: string, value: int}>  $segments
     * @param  list<string>  $colors
     */
    private function donutSegments(array $segments, array $colors): Collection
    {
        $circumference = 2 * M_PI * 40;
        $gap = min(2.5, $circumference / max(count($segments), 1) / 2);
        $availableCircumference = $circumference - ($gap * count($segments));
        $total = array_sum(array_column($segments, 'value'));
        $offset = 0.0;

        return collect($segments)->values()->map(function (array $segment, int $index) use (
            $circumference,
            $gap,
            $availableCircumference,
            $total,
            &$offset,
            $colors,
        ): array {
            $segmentLength = $total > 0
                ? $availableCircumference * ($segment['value'] / $total)
                : 0;
            $formattedLength = number_format($segmentLength, 3, '.', '');
            $formattedGap = number_format($circumference - $segmentLength, 3, '.', '');
            $formattedOffset = number_format($offset, 3, '.', '');
            $offset += $segmentLength + $gap;

            return [
                ...$segment,
                'percentage' => $total > 0 ? (int) round($segment['value'] / $total * 100) : 0,
                'color' => $colors[$index % count($colors)],
                'dasharray' => $formattedLength.' '.$formattedGap,
                'dashoffset' => '-'.$formattedOffset,
            ];
        });
    }

    /**
     * @return Collection<int, array{
     *     month: string,
     *     label: string,
     *     stock_in: int,
     *     stock_out: int,
     *     x: string,
     *     stock_in_y: string,
     *     stock_out_y: string
     * }>
     */
    private function inventoryActivityTrend(): Collection
    {
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };
        $startMonth = now()->startOfMonth()->subMonths(5);
        $movementsByMonth = InventoryMovement::query()
            ->selectRaw($monthExpression.' AS month')
            ->selectRaw("SUM(CASE WHEN type = 'in' THEN quantity ELSE 0 END) AS stock_in")
            ->selectRaw("SUM(CASE WHEN type = 'out' THEN quantity ELSE 0 END) AS stock_out")
            ->where('created_at', '>=', $startMonth)
            ->groupByRaw($monthExpression)
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        $months = collect(range(5, 0))->map(function (int $monthsAgo) use ($startMonth, $movementsByMonth): array {
            $month = $startMonth->copy()->addMonths($monthsAgo);
            $movement = $movementsByMonth->get($month->format('Y-m'));

            return [
                'month' => $month->format('Y-m'),
                'label' => $month->format('M'),
                'stock_in' => (int) ($movement?->stock_in ?? 0),
                'stock_out' => (int) ($movement?->stock_out ?? 0),
            ];
        });
        $maximumMovement = max(1, (int) $months->max(fn (array $month): int => max($month['stock_in'], $month['stock_out'])));

        return $months->map(fn (array $month, int $index): array => [
            ...$month,
            'x' => number_format(42 + ($index * 82.4), 1, '.', ''),
            'stock_in_y' => number_format(112 - ($month['stock_in'] / $maximumMovement * 88), 1, '.', ''),
            'stock_out_y' => number_format(112 - ($month['stock_out'] / $maximumMovement * 88), 1, '.', ''),
        ]);
    }
}
