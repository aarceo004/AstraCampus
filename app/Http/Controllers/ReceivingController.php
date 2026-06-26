<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReceivingHeader;
use App\Services\ReceivingCancellationService;
use App\Services\ReceivingPostingService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class ReceivingController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        [$defaultDateFrom, $defaultDateTo] = $settingsService->defaultDateRange();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $dateFrom = trim((string) $request->query('date_from', $defaultDateFrom));
        $dateTo = trim((string) $request->query('date_to', $defaultDateTo));
        $sort = trim((string) $request->query('sort', 'receiving_date'));
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $sortColumns = [
            'receiving_no' => 'receiving_no',
            'receiving_date' => 'receiving_date',
            'supplier_name' => 'supplier_name',
            'details_count' => 'details_count',
            'status' => 'status',
            'remarks' => 'display_remarks',
        ];
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'receiving_date';

        $receivings = ReceivingHeader::query()
            ->select('receiving_header.*')
            ->selectRaw('COALESCE(cancellation_reason, remarks, \'\') as display_remarks')
            ->withCount('details')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('receiving_no', 'like', "%{$search}%")
                        ->orWhere('supplier_name', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('receiving_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('receiving_date', '<=', $dateTo))
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('receiving_header.id', $direction)
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('Receiving/Index', [
            'receivings' => $receivings,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'statuses' => [
                ReceivingHeader::STATUS_POSTED,
                ReceivingHeader::STATUS_CANCELLED,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Receiving/Form', [
            'products' => $this->productOptions(),
        ]);
    }

    public function show(ReceivingHeader $receiving): Response
    {
        $receiving->load([
            'details.product:id,product_code,product_name,uom',
            'createdBy:id,name',
            'postedBy:id,name',
            'cancelledBy:id,name',
        ]);

        return Inertia::render('Receiving/Show', [
            'receiving' => $receiving,
        ]);
    }

    public function print(ReceivingHeader $receiving, SettingsService $settingsService): Response
    {
        $receiving->load([
            'details.product:id,product_code,product_name,uom',
            'createdBy:id,name',
            'postedBy:id,name',
            'cancelledBy:id,name',
        ]);

        return Inertia::render('Receiving/Print', [
            'receiving' => $receiving,
            'settings' => $settingsService->publicSettings(),
        ]);
    }

    public function store(Request $request, ReceivingPostingService $postingService): RedirectResponse
    {
        $data = $request->validate([
            'receiving_date' => ['required', 'date'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999999.999'],
            'items.*.unit_cost' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
        ]);

        $receiving = $postingService->post([
            'receiving_date' => $data['receiving_date'],
            'supplier_name' => $data['supplier_name'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'items' => $data['items'],
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('receiving.show', $receiving)
            ->with('success', "Receiving {$receiving->receiving_no} posted successfully.");
    }

    public function cancel(
        Request $request,
        ReceivingHeader $receiving,
        ReceivingCancellationService $cancellationService,
    ): RedirectResponse {
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $cancellationService->cancel($receiving, [
                'cancellation_reason' => $data['cancellation_reason'],
                'user_id' => $request->user()->id,
            ]);
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'cancellation_reason' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('receiving.index')
            ->with('success', "Receiving {$receiving->receiving_no} cancelled successfully.");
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
