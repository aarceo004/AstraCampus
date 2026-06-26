<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\SettingsService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryMovementController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();
        $search = trim((string) $request->query('search', ''));
        $productId = trim((string) $request->query('product_id', ''));
        $transactionType = trim((string) $request->query('transaction_type', ''));
        $dateFrom = trim((string) $request->query('date_from', $defaultDateFrom));
        $dateTo = trim((string) $request->query('date_to', $defaultDateTo));
        $sort = trim((string) $request->query('sort', 'transaction_date'));
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $sortColumns = [
            'transaction_date' => 'inventory_movements.transaction_date',
            'reference_no' => 'inventory_movements.reference_no',
            'product' => 'products.product_code',
            'transaction_type' => 'inventory_movements.transaction_type',
            'quantity_in' => 'inventory_movements.quantity_in',
            'quantity_out' => 'inventory_movements.quantity_out',
            'unit_cost' => 'inventory_movements.unit_cost',
            'remarks' => 'inventory_movements.remarks',
        ];
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'transaction_date';

        $movements = InventoryMovement::query()
            ->leftJoin('products', 'inventory_movements.product_id', '=', 'products.id')
            ->select('inventory_movements.*')
            ->with('product:id,product_code,product_name,uom')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference_no', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($query) use ($search) {
                            $query->where('product_code', 'like', "%{$search}%")
                                ->orWhere('product_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($productId !== '', fn ($query) => $query->where('product_id', $productId))
            ->when($transactionType !== '', fn ($query) => $query->where('transaction_type', $transactionType))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('transaction_date', '<=', $dateTo))
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('inventory_movements.id', $direction)
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('InventoryMovements/Index', [
            'movements' => $movements,
            'products' => $this->productOptions(),
            'transactionTypes' => $this->transactionTypes(),
            'filters' => [
                'search' => $search,
                'product_id' => $productId,
                'transaction_type' => $transactionType,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function balance(Request $request, StockService $stockService, SettingsService $settingsService): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category_id' => trim((string) $request->query('category_id', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        return Inertia::render('InventoryMovements/Balance', [
            'balances' => $stockService->stockBalancesQuery($filters)
                ->paginate($settingsService->rowsPerPage())
                ->withQueryString(),
            'categories' => Category::query()
                ->select('id', 'category_code', 'category_name')
                ->orderBy('category_code')
                ->get(),
            'statuses' => [
                Product::STATUS_ACTIVE,
                Product::STATUS_INACTIVE,
            ],
            'filters' => $filters,
        ]);
    }

    private function productOptions()
    {
        return Product::query()
            ->select('id', 'product_code', 'product_name')
            ->orderBy('product_code')
            ->get();
    }

    private function transactionTypes(): array
    {
        return [
            InventoryMovement::TYPE_BEGINNING,
            InventoryMovement::TYPE_RECEIVING,
            InventoryMovement::TYPE_RECEIVING_CANCEL,
            InventoryMovement::TYPE_SALES,
            InventoryMovement::TYPE_SALES_VOID,
            InventoryMovement::TYPE_ADJUSTMENT_IN,
            InventoryMovement::TYPE_ADJUSTMENT_OUT,
            InventoryMovement::TYPE_ADJUSTMENT_CANCEL,
        ];
    }
}
