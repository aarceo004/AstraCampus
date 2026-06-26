<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Services\SalesPostingService;
use App\Services\SalesVoidService;
use App\Services\SettingsService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class SalesController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $dateFrom = trim((string) $request->query('date_from', $defaultDateFrom));
        $dateTo = trim((string) $request->query('date_to', $defaultDateTo));
        $sort = trim((string) $request->query('sort', 'transaction_date'));
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $sortColumns = [
            'transaction_no' => 'transaction_no',
            'transaction_date' => 'transaction_date',
            'items_count' => 'items_count',
            'gross_amount' => 'gross_amount',
            'discount_amount' => 'discount_amount',
            'total_amount' => 'total_amount',
            'amount_paid' => 'amount_paid',
            'change_amount' => 'change_amount',
            'status' => 'status',
            'cashier_reason' => 'cashier_reason',
        ];
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'transaction_date';

        $sales = Sale::query()
            ->leftJoin('users as cashiers', 'sales.cashier_id', '=', 'cashiers.id')
            ->select('sales.*')
            ->selectRaw('COALESCE(sales.void_reason, cashiers.name, \'\') as cashier_reason')
            ->with('cashier:id,name')
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('transaction_no', 'like', "%{$search}%")
                        ->orWhere('void_reason', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('transaction_date', '<=', $dateTo))
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('sales.id', $direction)
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'statuses' => [
                Sale::STATUS_POSTED,
                Sale::STATUS_VOIDED,
            ],
        ]);
    }

    public function create(StockService $stockService, SettingsService $settingsService): Response
    {
        return Inertia::render('Sales/Form', [
            'products' => $stockService->stockBalances([
                'status' => Product::STATUS_ACTIVE,
            ])->map(fn ($product) => [
                'id' => $product->id,
                'product_code' => $product->product_code,
                'barcode' => $product->barcode,
                'product_name' => $product->product_name,
                'uom' => $product->uom,
                'selling_price' => $product->selling_price,
                'current_cost' => $product->current_cost,
                'current_stock' => number_format((float) $product->current_stock, 3, '.', ''),
            ])->values(),
            'posSettings' => $settingsService->posSettings(),
        ]);
    }

    public function receipt(Sale $sale, SettingsService $settingsService): Response
    {
        $sale->load([
            'cashier:id,name',
            'items.product:id,product_code,product_name,uom',
        ]);

        return Inertia::render('Sales/Receipt', [
            'sale' => $sale,
            'settings' => $settingsService->publicSettings(),
        ]);
    }

    public function store(Request $request, SalesPostingService $postingService): RedirectResponse
    {
        $data = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'discount_type' => ['nullable', 'string', Rule::in([Sale::DISCOUNT_NONE, Sale::DISCOUNT_AMOUNT, Sale::DISCOUNT_PERCENT])],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999999.999'],
        ]);

        try {
            $sale = $postingService->post([
                'transaction_date' => now(),
                'amount_paid' => $data['amount_paid'],
                'discount_type' => $data['discount_type'] ?? Sale::DISCOUNT_NONE,
                'discount_value' => $data['discount_value'] ?? 0,
                'items' => $data['items'],
                'user_id' => $request->user()->id,
            ]);
        } catch (RuntimeException $exception) {
            [$field, $message] = str_contains($exception->getMessage(), '|')
                ? explode('|', $exception->getMessage(), 2)
                : ['items', $exception->getMessage()];

            return back()->withErrors([
                $field => $message,
            ])->withInput();
        }

        return redirect()
            ->route('sales.receipt', $sale)
            ->with('success', "Sale {$sale->transaction_no} posted successfully.");
    }

    public function void(Request $request, Sale $sale, SalesVoidService $voidService): RedirectResponse
    {
        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $voidService->void($sale, [
                'void_reason' => $data['void_reason'],
                'user_id' => $request->user()->id,
            ]);
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'void_reason' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('sales.index')
            ->with('success', "Sale {$sale->transaction_no} voided successfully.");
    }
}
