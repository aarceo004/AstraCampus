<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesItem;
use App\Services\ReportExportService;
use App\Services\SettingsService;
use App\Services\StockService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as DownloadResponse;

class ReportController extends Controller
{
    public function inventoryBalance(Request $request, StockService $stockService, SettingsService $settingsService): Response
    {
        $payload = $this->inventoryBalancePayload($request, $stockService, $settingsService, true);

        return Inertia::render('Reports/InventoryBalance', [
            'balances' => $payload['rows'],
            'summary' => $payload['summary'],
            'categories' => $this->categoryOptions(),
            'statuses' => [
                Product::STATUS_ACTIVE,
                Product::STATUS_INACTIVE,
            ],
            'filters' => $payload['filters'],
        ]);
    }

    public function inventoryBalancePrint(Request $request, StockService $stockService, SettingsService $settingsService): Response
    {
        $payload = $this->inventoryBalancePayload($request, $stockService, $settingsService);

        return Inertia::render('Reports/Print', [
            'report' => [
                'type' => 'inventory-balance',
                'title' => 'Inventory Balance Report',
                'filters' => $payload['filters'],
                'rows' => $payload['rows'],
                'generated_at' => now()->format('Y-m-d H:i:s'),
                'settings' => $settingsService->publicSettings(),
            ],
        ]);
    }

    public function inventoryBalanceExcel(Request $request, StockService $stockService, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->inventoryBalancePayload($request, $stockService, $settingsService);

        return $exportService->excel(
            'Inventory Balance Report',
            $payload['filters'],
            $this->inventoryBalanceExportHeaders(),
            $this->inventoryBalanceExportRows($payload['rows']),
            [
                'Total Current Stock' => number_format((float) $payload['summary']['total_stock'], 2, '.', ''),
                'Total Stock Value' => number_format((float) $payload['summary']['total_value'], 2, '.', ''),
            ],
            $settingsService->publicSettings(),
        );
    }

    public function inventoryBalancePdf(Request $request, StockService $stockService, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->inventoryBalancePayload($request, $stockService, $settingsService);

        return $exportService->pdf(
            'Inventory Balance Report',
            $payload['filters'],
            $this->inventoryBalanceExportHeaders(),
            $this->inventoryBalanceExportRows($payload['rows']),
            [
                'Total Current Stock' => number_format((float) $payload['summary']['total_stock'], 2, '.', ''),
                'Total Stock Value' => number_format((float) $payload['summary']['total_value'], 2, '.', ''),
            ],
            $settingsService->publicSettings(),
        );
    }

    public function salesProfit(Request $request, SettingsService $settingsService): Response
    {
        $payload = $this->salesProfitPayload($request, $settingsService, true);

        return Inertia::render('Reports/SalesProfit', [
            'rows' => $payload['rows'],
            'summary' => $payload['summary'],
            'filters' => $payload['filters'],
            'statuses' => [
                Sale::STATUS_POSTED,
                Sale::STATUS_VOIDED,
            ],
        ]);
    }

    public function salesProfitPrint(Request $request, SettingsService $settingsService): Response
    {
        $payload = $this->salesProfitPayload($request, $settingsService);

        return Inertia::render('Reports/Print', [
            'report' => [
                'type' => 'sales-profit',
                'title' => 'Sales Profit Report',
                'filters' => $payload['filters'],
                'rows' => $payload['rows'],
                'summary' => $payload['summary'],
                'generated_at' => now()->format('Y-m-d H:i:s'),
                'settings' => $settingsService->publicSettings(),
            ],
        ]);
    }

    public function salesProfitExcel(Request $request, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->salesProfitPayload($request, $settingsService);

        return $exportService->excel(
            'Sales Profit Report',
            $payload['filters'],
            $this->salesProfitExportHeaders(),
            $this->salesProfitExportRows($payload['rows']),
            $this->salesProfitExportSummary($payload['summary']),
            $settingsService->publicSettings(),
        );
    }

    public function salesProfitPdf(Request $request, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->salesProfitPayload($request, $settingsService);

        return $exportService->pdf(
            'Sales Profit Report',
            $payload['filters'],
            $this->salesProfitExportHeaders(),
            $this->salesProfitExportRows($payload['rows']),
            $this->salesProfitExportSummary($payload['summary']),
            $settingsService->publicSettings(),
        );
    }

    public function lowStock(Request $request, StockService $stockService, SettingsService $settingsService): Response
    {
        $payload = $this->lowStockPayload($request, $stockService, $settingsService, true);

        return $this->simpleReport('Low Stock Report', 'low-stock', $payload, $this->stockAlertFilterFields(), $this->stockAlertColumns());
    }

    public function lowStockPrint(Request $request, StockService $stockService, SettingsService $settingsService): Response
    {
        $payload = $this->lowStockPayload($request, $stockService, $settingsService);

        return $this->simplePrintReport('Low Stock Report', 'low-stock', $payload, $this->stockAlertColumns(), $settingsService);
    }

    public function lowStockExcel(Request $request, StockService $stockService, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->lowStockPayload($request, $stockService, $settingsService);

        return $this->simpleExport($exportService, 'excel', 'Low Stock Report', $payload, $this->stockAlertColumns(), $settingsService);
    }

    public function lowStockPdf(Request $request, StockService $stockService, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->lowStockPayload($request, $stockService, $settingsService);

        return $this->simpleExport($exportService, 'pdf', 'Low Stock Report', $payload, $this->stockAlertColumns(), $settingsService);
    }

    public function outOfStock(Request $request, StockService $stockService, SettingsService $settingsService): Response
    {
        $payload = $this->outOfStockPayload($request, $stockService, $settingsService, true);

        return $this->simpleReport('Out of Stock Report', 'out-of-stock', $payload, $this->outOfStockFilterFields(), $this->stockAlertColumns());
    }

    public function outOfStockPrint(Request $request, StockService $stockService, SettingsService $settingsService): Response
    {
        $payload = $this->outOfStockPayload($request, $stockService, $settingsService);

        return $this->simplePrintReport('Out of Stock Report', 'out-of-stock', $payload, $this->stockAlertColumns(), $settingsService);
    }

    public function outOfStockExcel(Request $request, StockService $stockService, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->outOfStockPayload($request, $stockService, $settingsService);

        return $this->simpleExport($exportService, 'excel', 'Out of Stock Report', $payload, $this->stockAlertColumns(), $settingsService);
    }

    public function outOfStockPdf(Request $request, StockService $stockService, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->outOfStockPayload($request, $stockService, $settingsService);

        return $this->simpleExport($exportService, 'pdf', 'Out of Stock Report', $payload, $this->stockAlertColumns(), $settingsService);
    }

    public function voidSales(Request $request, SettingsService $settingsService): Response
    {
        $payload = $this->voidSalesPayload($request, $settingsService, true);

        return $this->simpleReport('Void Sales Report', 'void-sales', $payload, $this->dateSearchFilterFields('Transaction no, cashier, or reason'), $this->voidSalesColumns());
    }

    public function voidSalesPrint(Request $request, SettingsService $settingsService): Response
    {
        $payload = $this->voidSalesPayload($request, $settingsService);

        return $this->simplePrintReport('Void Sales Report', 'void-sales', $payload, $this->voidSalesColumns(), $settingsService);
    }

    public function voidSalesExcel(Request $request, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->voidSalesPayload($request, $settingsService);

        return $this->simpleExport($exportService, 'excel', 'Void Sales Report', $payload, $this->voidSalesColumns(), $settingsService);
    }

    public function voidSalesPdf(Request $request, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->voidSalesPayload($request, $settingsService);

        return $this->simpleExport($exportService, 'pdf', 'Void Sales Report', $payload, $this->voidSalesColumns(), $settingsService);
    }

    public function discounts(Request $request, SettingsService $settingsService): Response
    {
        $payload = $this->discountsPayload($request, $settingsService, true);

        return $this->simpleReport('Discount Report', 'discounts', $payload, $this->discountFilterFields(), $this->discountColumns());
    }

    public function discountsPrint(Request $request, SettingsService $settingsService): Response
    {
        $payload = $this->discountsPayload($request, $settingsService);

        return $this->simplePrintReport('Discount Report', 'discounts', $payload, $this->discountColumns(), $settingsService);
    }

    public function discountsExcel(Request $request, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->discountsPayload($request, $settingsService);

        return $this->simpleExport($exportService, 'excel', 'Discount Report', $payload, $this->discountColumns(), $settingsService);
    }

    public function discountsPdf(Request $request, SettingsService $settingsService, ReportExportService $exportService): DownloadResponse
    {
        $payload = $this->discountsPayload($request, $settingsService);

        return $this->simpleExport($exportService, 'pdf', 'Discount Report', $payload, $this->discountColumns(), $settingsService);
    }

    private function inventoryBalancePayload(Request $request, StockService $stockService, SettingsService $settingsService, bool $paginate = false): array
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category_id' => trim((string) $request->query('category_id', '')),
            'status' => trim((string) $request->query('status', Product::STATUS_ACTIVE)),
        ];

        return [
            'filters' => $filters,
            'rows' => $paginate
                ? $stockService->stockBalancesQuery($filters)->paginate($settingsService->rowsPerPage())->withQueryString()
                : $stockService->stockBalances($filters),
            'summary' => $stockService->stockBalanceSummary($filters),
        ];
    }

    private function salesProfitPayload(Request $request, SettingsService $settingsService, bool $paginate = false): array
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();

        $filters = [
            'date_from' => trim((string) $request->query('date_from', $defaultDateFrom)),
            'date_to' => trim((string) $request->query('date_to', $defaultDateTo)),
            'search' => trim((string) $request->query('search', '')),
            'status' => trim((string) $request->query('status', Sale::STATUS_POSTED)),
        ];

        $query = SalesItem::query()
            ->join('sales', 'sales_items.sales_id', '=', 'sales.id')
            ->join('products', 'sales_items.product_id', '=', 'products.id')
            ->when($filters['date_from'] !== '', fn ($query) => $query->whereDate('sales.transaction_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($query) => $query->whereDate('sales.transaction_date', '<=', $filters['date_to']))
            ->when($filters['status'] !== '', fn ($query) => $query->where('sales.status', $filters['status']))
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('products.product_code', 'like', "%{$search}%")
                        ->orWhere('products.product_name', 'like', "%{$search}%");
                });
            })
            ->groupBy('sales_items.product_id', 'products.product_code', 'products.product_name', 'products.uom')
            ->orderBy('products.product_code')
            ->select([
                'sales_items.product_id',
                'products.product_code',
                'products.product_name',
                'products.uom',
            ])
            ->selectRaw('SUM(sales_items.quantity) as total_quantity')
            ->selectRaw('SUM(sales_items.sales_amount) as sales_amount')
            ->selectRaw('SUM(sales_items.cost_amount) as cost_amount')
            ->selectRaw('SUM(sales_items.profit_amount) as profit_amount');

        $allRows = (clone $query)->get()->map(fn ($row) => $this->mapSalesProfitRow($row));
        $rows = $paginate
            ? $query->paginate($settingsService->rowsPerPage())->withQueryString()->through(fn ($row) => $this->mapSalesProfitRow($row))
            : $allRows;

        $summary = [
            'total_quantity' => round($allRows->sum(fn ($row) => (float) $row['total_quantity']), 3),
            'total_sales' => round($allRows->sum(fn ($row) => (float) $row['sales_amount']), 2),
            'total_cost' => round($allRows->sum(fn ($row) => (float) $row['cost_amount']), 2),
            'total_profit' => round($allRows->sum(fn ($row) => (float) $row['profit_amount']), 2),
        ];
        $summary['profit_percentage'] = $summary['total_sales'] > 0
            ? round(($summary['total_profit'] / $summary['total_sales']) * 100, 2)
            : 0;

        return [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => $summary,
        ];
    }

    private function lowStockPayload(Request $request, StockService $stockService, SettingsService $settingsService, bool $paginate = false): array
    {
        $threshold = (float) $request->query('threshold', $settingsService->int('inventory_low_stock_threshold'));
        $threshold = max($threshold, 0);
        $filters = $this->stockAlertFilters($request) + ['threshold' => number_format($threshold, 2, '.', '')];
        $query = $stockService->stockBalancesQuery($filters)
            ->whereRaw($this->currentStockExpression().' > 0')
            ->whereRaw($this->currentStockExpression().' <= ?', [$threshold]);

        $rows = $paginate
            ? $query->paginate($settingsService->rowsPerPage())->withQueryString()->through(fn ($row) => $this->mapStockAlertRow($row))
            : $query->get()->map(fn ($row) => $this->mapStockAlertRow($row));
        $allRows = $paginate
            ? $stockService->stockBalancesQuery($filters)
                ->whereRaw($this->currentStockExpression().' > 0')
                ->whereRaw($this->currentStockExpression().' <= ?', [$threshold])
                ->get()
                ->map(fn ($row) => $this->mapStockAlertRow($row))
            : $rows;

        return [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => [
                'Item Count' => number_format($allRows->count()),
                'Total Current Stock' => number_format($allRows->sum(fn ($row) => (float) $row['current_stock_raw']), 2, '.', ''),
            ],
        ];
    }

    private function outOfStockPayload(Request $request, StockService $stockService, SettingsService $settingsService, bool $paginate = false): array
    {
        $filters = $this->stockAlertFilters($request);
        $query = $stockService->stockBalancesQuery($filters)->whereRaw($this->currentStockExpression().' <= 0');

        $rows = $paginate
            ? $query->paginate($settingsService->rowsPerPage())->withQueryString()->through(fn ($row) => $this->mapStockAlertRow($row))
            : $query->get()->map(fn ($row) => $this->mapStockAlertRow($row));
        $allRows = $paginate
            ? $stockService->stockBalancesQuery($filters)
                ->whereRaw($this->currentStockExpression().' <= 0')
                ->get()
                ->map(fn ($row) => $this->mapStockAlertRow($row))
            : $rows;

        return [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => [
                'Item Count' => number_format($allRows->count()),
                'Zero or Negative Stock' => number_format($allRows->sum(fn ($row) => min((float) $row['current_stock_raw'], 0)), 2, '.', ''),
            ],
        ];
    }

    private function voidSalesPayload(Request $request, SettingsService $settingsService, bool $paginate = false): array
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();
        $filters = [
            'date_from' => trim((string) $request->query('date_from', $defaultDateFrom)),
            'date_to' => trim((string) $request->query('date_to', $defaultDateTo)),
            'search' => trim((string) $request->query('search', '')),
        ];

        $query = Sale::query()
            ->with(['cashier:id,name', 'voidedBy:id,name'])
            ->where('status', Sale::STATUS_VOIDED)
            ->when($filters['date_from'] !== '', fn ($query) => $query->whereDate('voided_at', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($query) => $query->whereDate('voided_at', '<=', $filters['date_to']))
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('transaction_no', 'like', "%{$search}%")
                        ->orWhere('void_reason', 'like', "%{$search}%")
                        ->orWhereHas('cashier', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('voidedBy', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('voided_at')
            ->orderByDesc('id');

        $rows = $paginate
            ? $query->paginate($settingsService->rowsPerPage())->withQueryString()->through(fn ($sale) => $this->mapVoidSaleRow($sale))
            : $query->get()->map(fn ($sale) => $this->mapVoidSaleRow($sale));
        $allRows = $paginate ? (clone $query)->get()->map(fn ($sale) => $this->mapVoidSaleRow($sale)) : $rows;

        return [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => [
                'Voided Transactions' => number_format($allRows->count()),
                'Total Voided Amount' => number_format($allRows->sum(fn ($row) => (float) $row['total_amount_raw']), 2, '.', ''),
            ],
        ];
    }

    private function discountsPayload(Request $request, SettingsService $settingsService, bool $paginate = false): array
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();
        $filters = [
            'date_from' => trim((string) $request->query('date_from', $defaultDateFrom)),
            'date_to' => trim((string) $request->query('date_to', $defaultDateTo)),
            'search' => trim((string) $request->query('search', '')),
            'status' => trim((string) $request->query('status', Sale::STATUS_POSTED)),
        ];

        $query = Sale::query()
            ->with('cashier:id,name')
            ->where('discount_amount', '>', 0)
            ->when($filters['date_from'] !== '', fn ($query) => $query->whereDate('transaction_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($query) => $query->whereDate('transaction_date', '<=', $filters['date_to']))
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('transaction_no', 'like', "%{$search}%")
                        ->orWhereHas('cashier', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        $rows = $paginate
            ? $query->paginate($settingsService->rowsPerPage())->withQueryString()->through(fn ($sale) => $this->mapDiscountRow($sale))
            : $query->get()->map(fn ($sale) => $this->mapDiscountRow($sale));
        $allRows = $paginate ? (clone $query)->get()->map(fn ($sale) => $this->mapDiscountRow($sale)) : $rows;

        return [
            'filters' => $filters,
            'rows' => $rows,
            'summary' => [
                'Discounted Transactions' => number_format($allRows->count()),
                'Gross Sales' => number_format($allRows->sum(fn ($row) => (float) $row['gross_amount_raw']), 2, '.', ''),
                'Total Discount' => number_format($allRows->sum(fn ($row) => (float) $row['discount_amount_raw']), 2, '.', ''),
                'Net Sales' => number_format($allRows->sum(fn ($row) => (float) $row['total_amount_raw']), 2, '.', ''),
            ],
        ];
    }

    private function mapSalesProfitRow(object $row): array
    {
        return [
            'product_id' => $row->product_id,
            'product_code' => $row->product_code,
            'product_name' => $row->product_name,
            'uom' => $row->uom,
            'total_quantity' => $row->total_quantity,
            'sales_amount' => $row->sales_amount,
            'cost_amount' => $row->cost_amount,
            'profit_amount' => $row->profit_amount,
            'profit_percentage' => (float) $row->sales_amount > 0
                ? round(((float) $row->profit_amount / (float) $row->sales_amount) * 100, 2)
                : 0,
        ];
    }

    private function mapStockAlertRow(object $row): array
    {
        $currentStock = (float) $row->current_stock;

        return [
            'product' => $row->product_code.' - '.$row->product_name,
            'category' => $row->category?->category_code ?? '-',
            'current_stock' => number_format($currentStock, 2, '.', '').' '.$row->uom,
            'current_stock_raw' => $currentStock,
            'current_cost' => number_format((float) $row->current_cost, 2, '.', ''),
            'stock_value' => number_format($currentStock * (float) $row->current_cost, 2, '.', ''),
            'status' => $row->status,
        ];
    }

    private function mapVoidSaleRow(Sale $sale): array
    {
        return [
            'transaction_no' => $sale->transaction_no,
            'transaction_date' => optional($sale->transaction_date)->format('M d, Y h:i A') ?? '-',
            'voided_at' => optional($sale->voided_at)->format('M d, Y h:i A') ?? '-',
            'cashier' => $sale->cashier?->name ?? '-',
            'voided_by' => $sale->voidedBy?->name ?? '-',
            'total_amount' => number_format((float) $sale->total_amount, 2, '.', ''),
            'total_amount_raw' => (float) $sale->total_amount,
            'reason' => $sale->void_reason ?: '-',
        ];
    }

    private function mapDiscountRow(Sale $sale): array
    {
        return [
            'transaction_no' => $sale->transaction_no,
            'transaction_date' => optional($sale->transaction_date)->format('M d, Y h:i A') ?? '-',
            'cashier' => $sale->cashier?->name ?? '-',
            'discount_type' => ucfirst($sale->discount_type),
            'discount_value' => number_format((float) $sale->discount_value, 2, '.', ''),
            'gross_amount' => number_format((float) $sale->gross_amount, 2, '.', ''),
            'gross_amount_raw' => (float) $sale->gross_amount,
            'discount_amount' => number_format((float) $sale->discount_amount, 2, '.', ''),
            'discount_amount_raw' => (float) $sale->discount_amount,
            'total_amount' => number_format((float) $sale->total_amount, 2, '.', ''),
            'total_amount_raw' => (float) $sale->total_amount,
            'status' => $sale->status,
        ];
    }

    private function simpleReport(string $title, string $type, array $payload, array $filterFields, array $columns): Response
    {
        return Inertia::render('Reports/SimpleReport', [
            'report' => [
                'title' => $title,
                'type' => $type,
                'columns' => $columns,
                'rows' => $payload['rows'],
                'summary' => $payload['summary'],
                'filters' => $payload['filters'],
                'filterFields' => $filterFields,
            ],
        ]);
    }

    private function simplePrintReport(string $title, string $type, array $payload, array $columns, SettingsService $settingsService): Response
    {
        return Inertia::render('Reports/Print', [
            'report' => [
                'type' => $type,
                'title' => $title,
                'filters' => $payload['filters'],
                'rows' => $this->publicRows($payload['rows']),
                'columns' => $columns,
                'summary_cards' => $payload['summary'],
                'generated_at' => now()->format('Y-m-d H:i:s'),
                'settings' => $settingsService->publicSettings(),
            ],
        ]);
    }

    private function simpleExport(ReportExportService $exportService, string $format, string $title, array $payload, array $columns, SettingsService $settingsService): DownloadResponse
    {
        $headers = collect($columns)->pluck('label')->all();
        $rows = $this->exportRows($this->publicRows($payload['rows']), $columns);

        return $exportService->{$format}(
            $title,
            $payload['filters'],
            $headers,
            $rows,
            $payload['summary'],
            $settingsService->publicSettings(),
        );
    }

    private function publicRows($rows): Collection
    {
        if ($rows instanceof LengthAwarePaginator) {
            return collect($rows->items());
        }

        return collect($rows);
    }

    private function exportRows(Collection $rows, array $columns): array
    {
        return $rows
            ->map(fn (array $row) => collect($columns)->map(fn (array $column) => $row[$column['key']] ?? '')->all())
            ->values()
            ->all();
    }

    private function stockAlertFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'category_id' => trim((string) $request->query('category_id', '')),
            'status' => Product::STATUS_ACTIVE,
        ];
    }

    private function currentStockExpression(): string
    {
        return '(COALESCE(movement_totals.total_in, 0) - COALESCE(movement_totals.total_out, 0))';
    }

    private function stockAlertFilterFields(): array
    {
        return [
            ['key' => 'search', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Code, barcode, or product'],
            ['key' => 'category_id', 'label' => 'Category', 'type' => 'select', 'options' => $this->categoryFilterOptions()],
            ['key' => 'threshold', 'label' => 'Threshold', 'type' => 'number', 'placeholder' => 'Low stock threshold'],
        ];
    }

    private function outOfStockFilterFields(): array
    {
        return [
            ['key' => 'search', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Code, barcode, or product'],
            ['key' => 'category_id', 'label' => 'Category', 'type' => 'select', 'options' => $this->categoryFilterOptions()],
        ];
    }

    private function dateSearchFilterFields(string $placeholder): array
    {
        return [
            ['key' => 'date_from', 'label' => 'Date From', 'type' => 'date'],
            ['key' => 'date_to', 'label' => 'Date To', 'type' => 'date'],
            ['key' => 'search', 'label' => 'Search', 'type' => 'text', 'placeholder' => $placeholder],
        ];
    }

    private function discountFilterFields(): array
    {
        return [
            ['key' => 'date_from', 'label' => 'Date From', 'type' => 'date'],
            ['key' => 'date_to', 'label' => 'Date To', 'type' => 'date'],
            ['key' => 'search', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Transaction no or cashier'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => [
                ['value' => '', 'label' => 'All'],
                ['value' => Sale::STATUS_POSTED, 'label' => Sale::STATUS_POSTED],
                ['value' => Sale::STATUS_VOIDED, 'label' => Sale::STATUS_VOIDED],
            ]],
        ];
    }

    private function stockAlertColumns(): array
    {
        return [
            ['key' => 'product', 'label' => 'Product'],
            ['key' => 'category', 'label' => 'Category'],
            ['key' => 'current_stock', 'label' => 'Current Stock', 'align' => 'right'],
            ['key' => 'current_cost', 'label' => 'Current Cost', 'align' => 'right'],
            ['key' => 'stock_value', 'label' => 'Stock Value', 'align' => 'right'],
            ['key' => 'status', 'label' => 'Status'],
        ];
    }

    private function voidSalesColumns(): array
    {
        return [
            ['key' => 'transaction_no', 'label' => 'Transaction No'],
            ['key' => 'transaction_date', 'label' => 'Sale Date'],
            ['key' => 'voided_at', 'label' => 'Void Date'],
            ['key' => 'cashier', 'label' => 'Cashier'],
            ['key' => 'voided_by', 'label' => 'Voided By'],
            ['key' => 'total_amount', 'label' => 'Amount', 'align' => 'right'],
            ['key' => 'reason', 'label' => 'Reason'],
        ];
    }

    private function discountColumns(): array
    {
        return [
            ['key' => 'transaction_no', 'label' => 'Transaction No'],
            ['key' => 'transaction_date', 'label' => 'Date'],
            ['key' => 'cashier', 'label' => 'Cashier'],
            ['key' => 'discount_type', 'label' => 'Type'],
            ['key' => 'discount_value', 'label' => 'Value', 'align' => 'right'],
            ['key' => 'gross_amount', 'label' => 'Gross', 'align' => 'right'],
            ['key' => 'discount_amount', 'label' => 'Discount', 'align' => 'right'],
            ['key' => 'total_amount', 'label' => 'Net', 'align' => 'right'],
            ['key' => 'status', 'label' => 'Status'],
        ];
    }

    private function categoryFilterOptions(): array
    {
        return collect([['value' => '', 'label' => 'All']])
            ->merge($this->categoryOptions()->map(fn ($category) => [
                'value' => (string) $category->id,
                'label' => $category->category_code.' - '.$category->category_name,
            ]))
            ->values()
            ->all();
    }

    private function inventoryBalanceExportHeaders(): array
    {
        return ['Product', 'Category', 'Total In', 'Total Out', 'Current Stock', 'Current Cost', 'Stock Value'];
    }

    private function inventoryBalanceExportRows($rows): array
    {
        return $rows->map(fn ($row) => [
            $row->product_code.' - '.$row->product_name,
            $row->category?->category_code ?? '-',
            number_format((float) $row->total_in, 2, '.', ''),
            number_format((float) $row->total_out, 2, '.', ''),
            number_format((float) $row->current_stock, 2, '.', '').' '.$row->uom,
            number_format((float) $row->current_cost, 2, '.', ''),
            number_format(((float) $row->current_stock) * ((float) $row->current_cost), 2, '.', ''),
        ])->values()->all();
    }

    private function salesProfitExportHeaders(): array
    {
        return ['Product', 'Quantity', 'Sales', 'Cost', 'Profit', 'Profit %'];
    }

    private function salesProfitExportRows($rows): array
    {
        return $rows->map(fn (array $row) => [
            $row['product_code'].' - '.$row['product_name'],
            number_format((float) $row['total_quantity'], 2, '.', '').' '.$row['uom'],
            number_format((float) $row['sales_amount'], 2, '.', ''),
            number_format((float) $row['cost_amount'], 2, '.', ''),
            number_format((float) $row['profit_amount'], 2, '.', ''),
            number_format((float) $row['profit_percentage'], 2, '.', '').'%',
        ])->values()->all();
    }

    private function salesProfitExportSummary(array $summary): array
    {
        return [
            'Total Sales' => number_format((float) $summary['total_sales'], 2, '.', ''),
            'Total Cost' => number_format((float) $summary['total_cost'], 2, '.', ''),
            'Total Profit' => number_format((float) $summary['total_profit'], 2, '.', ''),
            'Profit %' => number_format((float) $summary['profit_percentage'], 2, '.', '').'%',
        ];
    }

    private function categoryOptions()
    {
        return Category::query()
            ->select('id', 'category_code', 'category_name')
            ->orderBy('category_code')
            ->get();
    }
}
