<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\BeginningInventoryPostingService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BeginningInventoryController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();
        $search = trim((string) $request->query('search', ''));
        $productId = trim((string) $request->query('product_id', ''));
        $dateFrom = trim((string) $request->query('date_from', $defaultDateFrom));
        $dateTo = trim((string) $request->query('date_to', $defaultDateTo));
        $sort = trim((string) $request->query('sort', 'transaction_date'));
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $sortColumns = [
            'reference_no' => 'inventory_movements.reference_no',
            'product' => 'products.product_code',
            'quantity_in' => 'inventory_movements.quantity_in',
            'unit_cost' => 'inventory_movements.unit_cost',
            'transaction_date' => 'inventory_movements.transaction_date',
            'remarks' => 'inventory_movements.remarks',
        ];
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'transaction_date';

        $movements = InventoryMovement::query()
            ->leftJoin('products', 'inventory_movements.product_id', '=', 'products.id')
            ->select('inventory_movements.*')
            ->with('product:id,product_code,product_name,uom')
            ->where('transaction_type', InventoryMovement::TYPE_BEGINNING)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($query) use ($search) {
                            $query->where('product_code', 'like', "%{$search}%")
                                ->orWhere('product_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($productId !== '', fn ($query) => $query->where('product_id', $productId))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('transaction_date', '<=', $dateTo))
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('inventory_movements.id', $direction)
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('BeginningInventory/Index', [
            'movements' => $movements,
            'products' => $this->productOptions(),
            'filters' => [
                'search' => $search,
                'product_id' => $productId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('BeginningInventory/Form', [
            'products' => $this->productOptions(),
        ]);
    }

    public function store(Request $request, BeginningInventoryPostingService $postingService): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999999.999'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'transaction_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::findOrFail($data['product_id']);

        $postingService->post($product, [
            'quantity' => $data['quantity'],
            'unit_cost' => $data['unit_cost'],
            'transaction_date' => $data['transaction_date'],
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('beginning-inventory.index')
            ->with('success', 'Beginning inventory posted successfully.');
    }

    private function productOptions()
    {
        return Product::query()
            ->select('id', 'product_code', 'barcode', 'product_name', 'current_cost', 'uom')
            ->where('status', Product::STATUS_ACTIVE)
            ->orderBy('product_code')
            ->get();
    }
}
