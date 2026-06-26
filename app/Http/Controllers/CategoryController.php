<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $categories = Category::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('category_code', 'like', "%{$search}%")
                        ->orWhere('category_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('category_code')
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statuses' => [
                Category::STATUS_ACTIVE,
                Category::STATUS_INACTIVE,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Categories/Form', [
            'category' => null,
            'statuses' => [
                Category::STATUS_ACTIVE,
                Category::STATUS_INACTIVE,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        Category::create($data);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function quickStore(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        $category = Category::create($data);

        return response()->json([
            'category' => $category->only(['id', 'category_code', 'category_name']),
        ], 201);
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('Categories/Form', [
            'category' => $category,
            'statuses' => [
                Category::STATUS_ACTIVE,
                Category::STATUS_INACTIVE,
            ],
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validatedData($request, $category);
        $data['updated_by'] = $request->user()->id;

        $category->update($data);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    private function validatedData(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'category_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('categories', 'category_code')->ignore($category),
            ],
            'category_name' => ['required', 'string', 'max:100'],
            'status' => [
                'required',
                'string',
                Rule::in([Category::STATUS_ACTIVE, Category::STATUS_INACTIVE]),
            ],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
