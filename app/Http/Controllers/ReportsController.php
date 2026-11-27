<?php

namespace App\Http\Controllers;

use App\Exports\ReportsExcelExport;
use App\Models\Asset;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceRequest;
use App\Models\PurchaseRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportsController extends Controller
{
    private const REPORT_TYPES = [
        'assets' => 'Equipment report',
        'procurement' => 'Purchase report',
        'inventory' => 'Inventory report',
        'maintenance' => 'Maintenance report',
        'transactions' => 'Inventory transaction report',
        'monthly' => 'Monthly summary report',
    ];

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $reports = [
            [
                'type' => 'assets',
                'label' => self::REPORT_TYPES['assets'],
                'description' => 'Registered assets, assignment, condition, and availability.',
                'count' => $this->filterDates(Asset::query(), $filters)->count(),
            ],
            [
                'type' => 'procurement',
                'label' => self::REPORT_TYPES['procurement'],
                'description' => 'Purchase request status, requesters, and related purchase orders.',
                'count' => $this->filterDates(PurchaseRequest::query(), $filters)->count(),
            ],
            [
                'type' => 'inventory',
                'label' => self::REPORT_TYPES['inventory'],
                'description' => 'Inventory item quantities, reorder thresholds, and categories.',
                'count' => $this->filterDates(InventoryItem::query(), $filters)->count(),
            ],
            [
                'type' => 'maintenance',
                'label' => self::REPORT_TYPES['maintenance'],
                'description' => 'Service requests, linked assets, assigned personnel, and repair status.',
                'count' => $this->filterDates(MaintenanceRequest::query(), $filters)->count(),
            ],
            [
                'type' => 'monthly',
                'label' => self::REPORT_TYPES['monthly'],
                'description' => 'Monthly totals for purchases, inventory movements, equipment, and maintenance.',
                'count' => $this->monthlySummaryQuery($filters)->get()->count(),
            ],
            [
                'type' => 'transactions',
                'label' => self::REPORT_TYPES['transactions'],
                'description' => 'Stock-in and stock-out transactions, quantities, warehouses, and references.',
                'count' => $this->filterDates(InventoryMovement::query(), $filters)->count(),
            ],
        ];

        return view('reports.index', [
            'reports' => $reports,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, string $type): View
    {
        abort_unless(array_key_exists($type, self::REPORT_TYPES), 404);
        $filters = $this->validatedFilters($request);
        [$query, $headers, $rowFor] = $this->exportDefinition($type, $filters);
        $rows = $query->paginate(25)->withQueryString()->through(
            fn ($record): array => $rowFor($record),
        );

        return view('reports.show', [
            'type' => $type,
            'title' => self::REPORT_TYPES[$type],
            'headers' => $headers,
            'rows' => $rows,
            'filters' => $filters,
        ]);
    }

    public function export(Request $request, string $type, string $format = 'csv'): Response
    {
        abort_unless(array_key_exists($type, self::REPORT_TYPES), 404);
        $filters = $this->validatedFilters($request);
        [$query, $headers, $rowFor] = $this->exportDefinition($type, $filters);
        $filename = $type.'-report-'.now()->format('Y-m-d');

        if ($format === 'xlsx') {
            return Excel::download(
                new ReportsExcelExport($query, $headers, $rowFor),
                $filename.'.xlsx',
            );
        }

        if ($format === 'pdf') {
            $rows = $query->lazy(500)->map(
                fn ($record): array => array_map(
                    fn (mixed $value): mixed => $value instanceof \DateTimeInterface
                        ? $value->format('Y-m-d H:i:s')
                        : ($value ?? '—'),
                    $rowFor($record),
                ),
            )->all();

            return Pdf::loadView('reports.pdf', [
                'title' => self::REPORT_TYPES[$type],
                'headers' => $headers,
                'rows' => $rows,
                'filters' => $filters,
            ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        return response()->streamDownload(function () use ($query, $headers, $rowFor): void {
            $stream = fopen('php://output', 'w');

            if (! is_resource($stream)) {
                throw new \RuntimeException('Unable to open the report output stream.');
            }

            fputcsv($stream, $headers);

            foreach ($query->lazy(500) as $record) {
                fputcsv($stream, array_map(
                    fn (mixed $value): string => $this->safeCsvCell($value),
                    $rowFor($record),
                ));
            }

            fclose($stream);
        }, $filename.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{start_date?: string, end_date?: string}
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
    }

    /**
     * @param  array{start_date?: string, end_date?: string}  $filters
     */
    private function filterDates(Builder $query, array $filters): Builder
    {
        return $query
            ->when(isset($filters['start_date']), fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $filters['start_date']))
            ->when(isset($filters['end_date']), fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $filters['end_date']));
    }

    /**
     * @param  array{start_date?: string, end_date?: string}  $filters
     */
    private function monthlySummaryQuery(array $filters): QueryBuilder
    {
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };
        $metrics = [
            PurchaseRequest::class => 'purchases',
            InventoryMovement::class => 'inventory_movements',
            Asset::class => 'equipment',
            MaintenanceRequest::class => 'maintenance',
        ];
        $metricColumns = array_values($metrics);
        $queries = [];

        foreach ($metrics as $modelClass => $metric) {
            $projection = array_map(
                fn (string $column): string => $column === $metric
                    ? 'COUNT(*) as '.$column
                    : '0 as '.$column,
                $metricColumns,
            );
            $queries[] = $this->filterDates($modelClass::query(), $filters)
                ->selectRaw($monthExpression.' as month, '.implode(', ', $projection))
                ->groupByRaw($monthExpression)
                ->toBase();
        }

        $union = array_shift($queries);

        foreach ($queries as $query) {
            $union->unionAll($query);
        }

        return DB::query()
            ->fromSub($union, 'monthly_counts')
            ->selectRaw(implode(', ', [
                'month',
                ...array_map(fn (string $column): string => 'SUM('.$column.') as '.$column, $metricColumns),
            ]))
            ->groupBy('month')
            ->orderBy('month');
    }

    /**
     * @param  array{start_date?: string, end_date?: string}  $filters
     * @return array{Builder|QueryBuilder, list<string>, \Closure}
     */
    private function exportDefinition(string $type, array $filters): array
    {
        return match ($type) {
            'assets' => [
                $this->filterDates(Asset::query()->orderBy('id'), $filters),
                ['Asset name', 'Type', 'Serial number', 'Status', 'Condition', 'Assigned to', 'Department', 'Registered at'],
                fn (Asset $asset): array => [
                    $asset->name,
                    $asset->asset_type,
                    $asset->serial_number,
                    $asset->status,
                    $asset->condition,
                    $asset->assigned_to,
                    $asset->department,
                    $asset->created_at,
                ],
            ],
            'procurement' => [
                $this->filterDates(PurchaseRequest::query()->with([
                    'requester:id,name',
                    'purchaseOrder:id,purchase_request_id,order_number',
                ])->orderBy('id'), $filters),
                ['Request number', 'Title', 'Status', 'Requested by', 'Purchase order', 'Submitted at'],
                fn (PurchaseRequest $purchaseRequest): array => [
                    $purchaseRequest->request_number,
                    $purchaseRequest->title,
                    $purchaseRequest->status,
                    $purchaseRequest->requester?->name,
                    $purchaseRequest->purchaseOrder?->order_number,
                    $purchaseRequest->created_at,
                ],
            ],
            'inventory' => [
                $this->filterDates(InventoryItem::query()->withSum('stocks', 'quantity')->orderBy('id'), $filters),
                ['SKU', 'Item', 'Category', 'Unit', 'On hand', 'Reorder level', 'Active'],
                fn (InventoryItem $item): array => [
                    $item->sku,
                    $item->name,
                    $item->category,
                    $item->unit,
                    $item->stocks_sum_quantity ?? 0,
                    $item->reorder_level,
                    $item->is_active ? 'Yes' : 'No',
                ],
            ],
            'maintenance' => [
                $this->filterDates(MaintenanceRequest::query()->with([
                    'asset:id,name,serial_number',
                    'requester:id,name',
                    'workOrder.assignee:id,name',
                ])->orderBy('id'), $filters),
                ['Request title', 'Asset', 'Serial number', 'Priority', 'Status', 'Requested by', 'Assigned to', 'Submitted at'],
                fn (MaintenanceRequest $maintenanceRequest): array => [
                    $maintenanceRequest->title,
                    $maintenanceRequest->asset->name,
                    $maintenanceRequest->asset->serial_number,
                    $maintenanceRequest->priority,
                    $maintenanceRequest->status,
                    $maintenanceRequest->requester?->name,
                    $maintenanceRequest->workOrder?->assignee?->name,
                    $maintenanceRequest->created_at,
                ],
            ],
            'transactions' => [
                $this->filterDates(InventoryMovement::query()->with([
                    'item:id,name,sku,unit',
                    'warehouse:id,name',
                    'performedBy:id,name',
                ])->orderBy('id'), $filters),
                ['Item', 'SKU', 'Type', 'Quantity', 'Unit', 'Warehouse', 'Reference', 'Recorded by', 'Recorded at'],
                fn (InventoryMovement $movement): array => [
                    $movement->item->name,
                    $movement->item->sku,
                    $movement->type === 'in' ? 'Stock in' : 'Stock out',
                    $movement->quantity,
                    $movement->item->unit,
                    $movement->warehouse->name,
                    $movement->reference,
                    $movement->performedBy?->name,
                    $movement->created_at,
                ],
            ],
            'monthly' => [
                $this->monthlySummaryQuery($filters),
                ['Month', 'Purchase requests', 'Inventory movements', 'Equipment registered', 'Maintenance requests'],
                fn (object $summary): array => [
                    Carbon::parse($summary->month.'-01')->format('F Y'),
                    (int) $summary->purchases,
                    (int) $summary->inventory_movements,
                    (int) $summary->equipment,
                    (int) $summary->maintenance,
                ],
            ],
        };
    }

    private function safeCsvCell(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i:s');
        }

        $cell = (string) ($value ?? '');

        return preg_match('/^[\x00-\x20]*[=+\-@]/', $cell) === 1
            ? "'".$cell
            : $cell;
    }
}
