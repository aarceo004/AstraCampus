<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductCostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterFileImportController extends Controller
{
    private const SESSION_KEY = 'master_file_import_preview';

    public function index(Request $request): Response
    {
        $preview = $request->session()->get(self::SESSION_KEY);

        return Inertia::render('Imports/Index', [
            'profiles' => $this->profiles(),
            'selectedProfile' => $preview['profile'] ?? 'products',
            'preview' => $preview,
        ]);
    }

    public function sample(string $profile): StreamedResponse
    {
        $profileConfig = $this->profile($profile);
        abort_unless($profileConfig, 404);

        return response()->streamDownload(function () use ($profileConfig) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $profileConfig['headers']);

            foreach ($profileConfig['sample_rows'] as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $profileConfig['sample_filename'], [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function preview(Request $request): Response|RedirectResponse
    {
        $data = $request->validate([
            'profile' => ['required', 'string'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);
        $profile = $this->profile($data['profile']);

        if (! $profile) {
            return back()->withErrors(['profile' => 'Select a valid import profile.']);
        }

        $preview = $this->buildPreview($profile, $data['profile'], $request);
        $request->session()->put(self::SESSION_KEY, $preview);

        return Inertia::render('Imports/Index', [
            'profiles' => $this->profiles(),
            'selectedProfile' => $data['profile'],
            'preview' => $preview,
        ]);
    }

    public function apply(Request $request, ProductCostService $productCostService): RedirectResponse
    {
        $data = $request->validate([
            'profile' => ['required', 'string'],
            'token' => ['required', 'string'],
        ]);
        $preview = $request->session()->get(self::SESSION_KEY);

        if (! $preview || $preview['profile'] !== $data['profile'] || $preview['token'] !== $data['token']) {
            return back()->withErrors(['import' => 'Preview the file again before applying the import.']);
        }

        if ($preview['summary']['invalid'] > 0) {
            return back()->withErrors(['import' => 'Fix all row errors before applying the import.']);
        }

        DB::transaction(function () use ($preview, $request, $productCostService) {
            foreach ($preview['rows'] as $row) {
                $this->applyRow($preview['profile'], $row['data'], $request->user()->id, $productCostService);
            }
        });

        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('imports.index')
            ->with('success', "{$preview['summary']['valid']} row(s) imported successfully.");
    }

    private function buildPreview(array $profile, string $profileKey, Request $request): array
    {
        [$headers, $records] = $this->readCsv($request->file('file')->getRealPath());
        $missingHeaders = array_values(array_diff($profile['headers'], $headers));
        $rows = [];
        $seenKeys = [];

        if ($missingHeaders !== []) {
            return [
                'profile' => $profileKey,
                'token' => Str::uuid()->toString(),
                'filename' => $request->file('file')->getClientOriginalName(),
                'headers' => $headers,
                'missing_headers' => $missingHeaders,
                'rows' => [],
                'summary' => [
                    'total' => 0,
                    'valid' => 0,
                    'invalid' => count($missingHeaders),
                ],
            ];
        }

        foreach ($records as $record) {
            $errors = $this->validateRow($profileKey, $record['data'], $seenKeys);
            $rows[] = [
                'row_number' => $record['row_number'],
                'data' => $record['data'],
                'errors' => $errors,
                'status' => $errors === [] ? 'Valid' : 'Error',
            ];
        }

        $invalid = collect($rows)->filter(fn ($row) => $row['errors'] !== [])->count();

        return [
            'profile' => $profileKey,
            'token' => Str::uuid()->toString(),
            'filename' => $request->file('file')->getClientOriginalName(),
            'headers' => $headers,
            'missing_headers' => [],
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
                'valid' => count($rows) - $invalid,
                'invalid' => $invalid,
            ],
        ];
    }

    private function readCsv(string $path): array
    {
        $file = new \SplFileObject($path);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);
        $rawHeaders = [];
        $records = [];

        foreach ($file as $index => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($rawHeaders === []) {
                $rawHeaders = array_map(fn ($header) => $this->normalizeHeader((string) $header), $row);
                continue;
            }

            $data = [];
            foreach ($rawHeaders as $headerIndex => $header) {
                if ($header === '') {
                    continue;
                }

                $data[$header] = trim((string) ($row[$headerIndex] ?? ''));
            }

            if (collect($data)->every(fn ($value) => $value === '')) {
                continue;
            }

            $records[] = [
                'row_number' => $index + 1,
                'data' => $data,
            ];
        }

        return [$rawHeaders, $records];
    }

    private function normalizeHeader(string $header): string
    {
        return Str::of($header)
            ->replace("\u{FEFF}", '')
            ->trim()
            ->lower()
            ->replace(' ', '_')
            ->toString();
    }

    private function validateRow(string $profile, array $data, array &$seenKeys): array
    {
        $errors = [];

        return match ($profile) {
            'categories' => $this->validateCategoryRow($data, $seenKeys, $errors),
            'products' => $this->validateProductRow($data, $seenKeys, $errors),
            'product-costs' => $this->validateProductCostRow($data, $errors),
            default => ['Invalid import profile.'],
        };
    }

    private function validateCategoryRow(array $data, array &$seenKeys, array $errors): array
    {
        $code = strtoupper($data['category_code'] ?? '');

        if ($code === '') {
            $errors[] = 'category_code is required.';
        } elseif (isset($seenKeys[$code])) {
            $errors[] = 'Duplicate category_code in file.';
        }

        $seenKeys[$code] = true;

        if (($data['category_name'] ?? '') === '') {
            $errors[] = 'category_name is required.';
        }

        if (! $this->normalizeStatus($data['status'] ?? '', Category::STATUS_ACTIVE)) {
            $errors[] = 'status must be Active or Inactive.';
        }

        return $errors;
    }

    private function validateProductRow(array $data, array &$seenKeys, array $errors): array
    {
        $code = strtoupper($data['product_code'] ?? '');

        if ($code === '') {
            $errors[] = 'product_code is required.';
        } elseif (isset($seenKeys[$code])) {
            $errors[] = 'Duplicate product_code in file.';
        }

        $seenKeys[$code] = true;

        if (($data['product_name'] ?? '') === '') {
            $errors[] = 'product_name is required.';
        }

        if (! Category::where('category_code', $data['category_code'] ?? '')->exists()) {
            $errors[] = 'category_code does not exist.';
        }

        if (($data['uom'] ?? '') === '') {
            $errors[] = 'uom is required.';
        }

        if (! is_numeric($data['selling_price'] ?? null) || (float) $data['selling_price'] < 0) {
            $errors[] = 'selling_price must be zero or greater.';
        }

        if (($data['current_cost'] ?? '') !== '' && (! is_numeric($data['current_cost']) || (float) $data['current_cost'] < 0)) {
            $errors[] = 'current_cost must be zero or greater.';
        }

        if (! $this->normalizeStatus($data['status'] ?? '', Product::STATUS_ACTIVE)) {
            $errors[] = 'status must be Active or Inactive.';
        }

        return $errors;
    }

    private function validateProductCostRow(array $data, array $errors): array
    {
        if (! Product::where('product_code', $data['product_code'] ?? '')->exists()) {
            $errors[] = 'product_code does not exist.';
        }

        if (! is_numeric($data['cost'] ?? null) || (float) $data['cost'] <= 0) {
            $errors[] = 'cost must be greater than zero.';
        }

        if (($data['effective_date'] ?? '') === '' || ! strtotime($data['effective_date'])) {
            $errors[] = 'effective_date is required and must be a valid date.';
        }

        return $errors;
    }

    private function applyRow(string $profile, array $data, int $userId, ProductCostService $productCostService): void
    {
        match ($profile) {
            'categories' => $this->applyCategory($data, $userId),
            'products' => $this->applyProduct($data, $userId),
            'product-costs' => $this->applyProductCost($data, $userId, $productCostService),
            default => null,
        };
    }

    private function applyCategory(array $data, int $userId): void
    {
        $category = Category::firstOrNew(['category_code' => $data['category_code']]);
        $category->fill([
            'category_name' => $data['category_name'],
            'status' => $this->normalizeStatus($data['status'] ?? '', Category::STATUS_ACTIVE),
            'remarks' => $data['remarks'] ?? null,
            'updated_by' => $userId,
        ]);

        if (! $category->exists) {
            $category->created_by = $userId;
        }

        $category->save();
    }

    private function applyProduct(array $data, int $userId): void
    {
        $category = Category::where('category_code', $data['category_code'])->firstOrFail();
        $product = Product::firstOrNew(['product_code' => $data['product_code']]);
        $product->fill([
            'barcode' => $data['barcode'] ?: null,
            'product_name' => $data['product_name'],
            'category_id' => $category->id,
            'uom' => $data['uom'],
            'selling_price' => $data['selling_price'],
            'current_cost' => $data['current_cost'] === '' ? ($product->current_cost ?? 0) : $data['current_cost'],
            'status' => $this->normalizeStatus($data['status'] ?? '', Product::STATUS_ACTIVE),
            'updated_by' => $userId,
        ]);

        if (! $product->exists) {
            $product->created_by = $userId;
        }

        $product->save();
    }

    private function applyProductCost(array $data, int $userId, ProductCostService $productCostService): void
    {
        $product = Product::where('product_code', $data['product_code'])->firstOrFail();

        $productCostService->createCost($product, [
            'cost' => $data['cost'],
            'effective_date' => $data['effective_date'],
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $userId,
        ]);
    }

    private function normalizeStatus(string $status, string $default): ?string
    {
        $value = strtolower(trim($status));

        if ($value === '') {
            return $default;
        }

        return match ($value) {
            strtolower(Category::STATUS_ACTIVE) => Category::STATUS_ACTIVE,
            strtolower(Category::STATUS_INACTIVE) => Category::STATUS_INACTIVE,
            default => null,
        };
    }

    private function profile(string $profile): ?array
    {
        return collect($this->profiles())->firstWhere('key', $profile);
    }

    private function profiles(): array
    {
        return [
            [
                'key' => 'categories',
                'label' => 'Categories',
                'description' => 'Create or update category master records by category code.',
                'headers' => ['category_code', 'category_name', 'status', 'remarks'],
                'sample_filename' => 'storewise_category_import_sample.csv',
                'sample_rows' => [
                    ['DRINKS', 'Drinks', 'Active', 'Beverage items'],
                    ['SNACKS', 'Snacks', 'Active', 'Packaged food items'],
                ],
            ],
            [
                'key' => 'products',
                'label' => 'Products',
                'description' => 'Create or update product master records by product code.',
                'headers' => ['product_code', 'barcode', 'product_name', 'category_code', 'uom', 'selling_price', 'current_cost', 'status'],
                'sample_filename' => 'storewise_product_import_sample.csv',
                'sample_rows' => [
                    ['0001', '101293899', 'Cobra energy drink', 'DRINKS', 'PCS', '30.00', '25.50', 'Active'],
                    ['0002', '201293899', 'Mang Juan chicharon', 'SNACKS', 'PCS', '28.00', '20.00', 'Active'],
                ],
            ],
            [
                'key' => 'product-costs',
                'label' => 'Cost Overrides',
                'description' => 'Post manual cost history or initial cost setup by product code.',
                'headers' => ['product_code', 'cost', 'effective_date', 'remarks'],
                'sample_filename' => 'storewise_product_cost_import_sample.csv',
                'sample_rows' => [
                    ['0001', '25.50', now()->toDateString(), 'Supplier cost update'],
                    ['0002', '20.00', now()->toDateString(), 'Opening cost'],
                ],
            ],
        ];
    }
}
