<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCost;
use App\Services\ProductCostService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductCostController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $productId = trim((string) $request->query('product_id', ''));
        $sort = trim((string) $request->query('sort', 'effective_date'));
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $sortColumns = [
            'product' => 'products.product_code',
            'cost' => 'product_costs.cost',
            'current_cost' => 'products.current_cost',
            'effective_date' => 'product_costs.effective_date',
            'remarks' => 'product_costs.remarks',
        ];
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'effective_date';

        $costs = ProductCost::query()
            ->leftJoin('products', 'product_costs.product_id', '=', 'products.id')
            ->select('product_costs.*')
            ->with('product:id,product_code,product_name,current_cost')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('product', function ($query) use ($search) {
                    $query->where('product_code', 'like', "%{$search}%")
                        ->orWhere('product_name', 'like', "%{$search}%");
                });
            })
            ->when($productId !== '', fn ($query) => $query->where('product_id', $productId))
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('product_costs.id', $direction)
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('ProductCosts/Index', [
            'costs' => $costs,
            'products' => $this->productOptions(),
            'filters' => [
                'search' => $search,
                'product_id' => $productId,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('ProductCosts/Form', [
            'products' => $this->productOptions(),
        ]);
    }

    public function store(Request $request, ProductCostService $productCostService): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'cost' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'effective_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::findOrFail($data['product_id']);

        $productCostService->createCost($product, [
            'cost' => $data['cost'],
            'effective_date' => $data['effective_date'],
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('product-costs.index')
            ->with('success', 'Cost override posted successfully.');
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
