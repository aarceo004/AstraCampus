<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = trim((string) $request->query('category_id', ''));
        $status = trim((string) $request->query('status', ''));

        $products = Product::query()
            ->with('category:id,category_code,category_name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('product_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('product_name', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('product_code')
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => $this->categoryOptions(),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'status' => $status,
            ],
            'statuses' => [
                Product::STATUS_ACTIVE,
                Product::STATUS_INACTIVE,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Form', [
            'product' => null,
            'categories' => $this->categoryOptions(),
            'statuses' => [
                Product::STATUS_ACTIVE,
                Product::STATUS_INACTIVE,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        Product::create($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Products/Form', [
            'product' => $product,
            'categories' => $this->categoryOptions(),
            'statuses' => [
                Product::STATUS_ACTIVE,
                Product::STATUS_INACTIVE,
            ],
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedData($request, $product);
        $data['updated_by'] = $request->user()->id;

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'product_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('products', 'product_code')->ignore($product),
            ],
            'barcode' => ['nullable', 'string', 'max:50'],
            'product_name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'uom' => ['required', 'string', 'max:20'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'current_cost' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'status' => [
                'required',
                'string',
                Rule::in([Product::STATUS_ACTIVE, Product::STATUS_INACTIVE]),
            ],
        ]);
    }

    private function categoryOptions()
    {
        return Category::query()
            ->select('id', 'category_code', 'category_name')
            ->where('status', Category::STATUS_ACTIVE)
            ->orderBy('category_code')
            ->get();
    }
}
