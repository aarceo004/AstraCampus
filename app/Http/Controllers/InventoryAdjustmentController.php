<?php

namespace App\Http\Controllers;

use App\Models\InventoryAdjustment;
use App\Models\Product;
use App\Services\InventoryAdjustmentCancellationService;
use App\Services\InventoryAdjustmentPostingService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class InventoryAdjustmentController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));
        $dateFrom = trim((string) $request->query('date_from', $defaultDateFrom));
        $dateTo = trim((string) $request->query('date_to', $defaultDateTo));
        $sort = trim((string) $request->query('sort', 'adjustment_date'));
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $sortColumns = [
            'adjustment_no' => 'adjustment_no',
            'adjustment_date' => 'adjustment_date',
            'adjustment_type' => 'adjustment_type',
            'details_count' => 'details_count',
            'status' => 'status',
            'remarks' => 'display_remarks',
        ];
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'adjustment_date';

        $adjustments = InventoryAdjustment::query()
            ->select('inventory_adjustments.*')
            ->selectRaw('COALESCE(cancellation_reason, remarks, \'\') as display_remarks')
            ->withCount('details')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('adjustment_no', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%")
                        ->orWhere('cancellation_reason', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($type !== '', fn ($query) => $query->where('adjustment_type', $type))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('adjustment_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('adjustment_date', '<=', $dateTo))
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('inventory_adjustments.id', $direction)
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('InventoryAdjustments/Index', [
            'adjustments' => $adjustments,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'type' => $type,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'statuses' => [
                InventoryAdjustment::STATUS_POSTED,
                InventoryAdjustment::STATUS_CANCELLED,
            ],
            'types' => [
                InventoryAdjustment::TYPE_IN,
                InventoryAdjustment::TYPE_OUT,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('InventoryAdjustments/Form', [
            'products' => $this->productOptions(),
            'types' => [
                InventoryAdjustment::TYPE_IN,
                InventoryAdjustment::TYPE_OUT,
            ],
        ]);
    }

    public function show(InventoryAdjustment $inventoryAdjustment): Response
    {
        $inventoryAdjustment->load([
            'details.product:id,product_code,product_name,uom',
            'createdBy:id,name',
            'postedBy:id,name',
            'cancelledBy:id,name',
        ]);

        return Inertia::render('InventoryAdjustments/Show', [
            'adjustment' => $inventoryAdjustment,
        ]);
    }

    public function print(InventoryAdjustment $inventoryAdjustment, SettingsService $settingsService): Response
    {
        $inventoryAdjustment->load([
            'details.product:id,product_code,product_name,uom',
            'createdBy:id,name',
            'postedBy:id,name',
            'cancelledBy:id,name',
        ]);

        return Inertia::render('InventoryAdjustments/Print', [
            'adjustment' => $inventoryAdjustment,
            'settings' => $settingsService->publicSettings(),
        ]);
    }

    public function store(Request $request, InventoryAdjustmentPostingService $postingService): RedirectResponse
    {
        $data = $request->validate([
            'adjustment_date' => ['required', 'date'],
            'adjustment_type' => ['required', Rule::in([InventoryAdjustment::TYPE_IN, InventoryAdjustment::TYPE_OUT])],
            'remarks' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999999.999'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
        ]);

        try {
            $adjustment = $postingService->post([
                'adjustment_date' => $data['adjustment_date'],
                'adjustment_type' => $data['adjustment_type'],
                'remarks' => $data['remarks'],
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
            ->route('inventory-adjustments.show', $adjustment)
            ->with('success', "Inventory adjustment {$adjustment->adjustment_no} posted successfully.");
    }

    public function cancel(
        Request $request,
        InventoryAdjustment $inventoryAdjustment,
        InventoryAdjustmentCancellationService $cancellationService,
    ): RedirectResponse {
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $cancellationService->cancel($inventoryAdjustment, [
                'cancellation_reason' => $data['cancellation_reason'],
                'user_id' => $request->user()->id,
            ]);
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'cancellation_reason' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('inventory-adjustments.index')
            ->with('success', "Inventory adjustment {$inventoryAdjustment->adjustment_no} cancelled successfully.");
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
