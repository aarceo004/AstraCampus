<?php

namespace App\Http\Controllers;

use App\Models\BillingHeader;
use App\Models\EnrollmentHeader;
use App\Models\FeeType;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $billings = BillingHeader::query()
            ->with(['student', 'enrollment.term.schoolYear'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query
                    ->where('billing_no', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($student) => $student
                        ->where('student_no', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString()
            ->through(fn (BillingHeader $billing) => $this->payload($billing));

        return Inertia::render('Billing/Index', [
            'billings' => $billings,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(SettingsService $settings): Response
    {
        return Inertia::render('Billing/Form', [
            'billing' => null,
            'options' => $this->options(),
            'nextBillingNo' => $this->nextNumber($settings->get('prefix_billing'), 'billing_headers', 'billing_no'),
            'nextPaymentNo' => $this->nextNumber($settings->get('prefix_payment'), 'payments', 'payment_no'),
        ]);
    }

    public function store(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $this->validated($request, $settings);

        $billing = DB::transaction(function () use ($data, $request) {
            $billing = BillingHeader::create($data['header'] + [
                'created_by' => $request->user()->id,
            ]);

            $this->syncItems($billing, $data['items']);
            $this->recalculate($billing);

            return $billing;
        });

        return redirect()
            ->route('billing.edit', $billing)
            ->with('success', 'Billing assessment created successfully.');
    }

    public function edit(BillingHeader $billing, SettingsService $settings): Response
    {
        return Inertia::render('Billing/Form', [
            'billing' => $this->payload($billing->load(['student', 'enrollment.term.schoolYear', 'items.feeType', 'payments'])),
            'options' => $this->options(),
            'nextBillingNo' => null,
            'nextPaymentNo' => $this->nextNumber($settings->get('prefix_payment'), 'payments', 'payment_no'),
        ]);
    }

    public function update(Request $request, BillingHeader $billing, SettingsService $settings): RedirectResponse
    {
        abort_if($billing->status === 'Void', 422, 'Voided billings cannot be edited.');

        $data = $this->validated($request, $settings, $billing);

        DB::transaction(function () use ($billing, $data, $request) {
            $billing->update($data['header'] + [
                'updated_by' => $request->user()->id,
            ]);

            $this->syncItems($billing, $data['items']);
            $this->recalculate($billing);
        });

        return redirect()
            ->route('billing.edit', $billing)
            ->with('success', 'Billing assessment updated successfully.');
    }

    public function payment(Request $request, BillingHeader $billing, SettingsService $settings): RedirectResponse
    {
        abort_if($billing->status === 'Void', 422, 'Cannot post payment to a voided billing record.');

        $validated = $request->validate([
            'payment_no' => ['nullable', 'string', 'max:30', Rule::unique('payments', 'payment_no')],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'payment_method' => ['required', Rule::in(['Cash', 'GCash', 'Bank Transfer', 'Card', 'Check', 'Other'])],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($billing, $validated, $settings, $request) {
            $billing->payments()->create([
                'payment_no' => $validated['payment_no'] ?: $this->nextNumber($settings->get('prefix_payment'), 'payments', 'payment_no'),
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'reference_no' => $validated['reference_no'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'received_by' => $request->user()->id,
            ]);

            $this->recalculate($billing);
        });

        return redirect()
            ->route('billing.edit', $billing)
            ->with('success', 'Payment posted successfully.');
    }

    public function void(Request $request, BillingHeader $billing): RedirectResponse
    {
        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $billing->update([
            'status' => 'Void',
            'remarks' => $validated['remarks'] ?? $billing->remarks,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('billing.index')
            ->with('success', 'Billing assessment voided successfully.');
    }

    private function validated(Request $request, SettingsService $settings, ?BillingHeader $billing = null): array
    {
        $validated = $request->validate([
            'billing_no' => ['nullable', 'string', 'max:30', Rule::unique('billing_headers', 'billing_no')->ignore($billing)],
            'enrollment_header_id' => ['required', 'exists:enrollment_headers,id'],
            'billing_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fee_type_id' => ['nullable', 'exists:fee_types,id'],
            'items.*.description' => ['required', 'string', 'max:150'],
            'items.*.amount' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
        ]);

        $enrollment = EnrollmentHeader::query()->findOrFail($validated['enrollment_header_id']);

        $hasExisting = BillingHeader::query()
            ->where('enrollment_header_id', $enrollment->id)
            ->where('status', '!=', 'Void')
            ->when($billing, fn ($query) => $query->whereKeyNot($billing->id))
            ->exists();

        if ($hasExisting) {
            throw ValidationException::withMessages([
                'enrollment_header_id' => 'This enrollment already has an active billing assessment.',
            ]);
        }

        return [
            'header' => [
                'billing_no' => $validated['billing_no'] ?: $this->nextNumber($settings->get('prefix_billing'), 'billing_headers', 'billing_no'),
                'enrollment_header_id' => $enrollment->id,
                'student_id' => $enrollment->student_id,
                'billing_date' => $validated['billing_date'],
                'remarks' => $validated['remarks'] ?? null,
            ],
            'items' => $validated['items'],
        ];
    }

    private function syncItems(BillingHeader $billing, array $items): void
    {
        $billing->items()->delete();

        foreach ($items as $item) {
            $billing->items()->create([
                'fee_type_id' => $item['fee_type_id'] ?? null,
                'description' => $item['description'],
                'amount' => $item['amount'],
            ]);
        }
    }

    private function recalculate(BillingHeader $billing): void
    {
        $billing->loadMissing(['items', 'payments']);

        $total = (float) $billing->items()->sum('amount');
        $paid = (float) $billing->payments()->where('status', 'Posted')->sum('amount');
        $balance = max($total - $paid, 0);
        $status = $total <= 0 ? 'Unpaid' : ($balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid'));

        $billing->update([
            'total_amount' => $total,
            'paid_amount' => $paid,
            'balance_amount' => $balance,
            'status' => $billing->status === 'Void' ? 'Void' : $status,
        ]);
    }

    private function options(): array
    {
        return [
            'enrollments' => EnrollmentHeader::query()
                ->with(['student', 'term.schoolYear'])
                ->where('status', 'Enrolled')
                ->orderByDesc('enrollment_date')
                ->get()
                ->map(fn (EnrollmentHeader $enrollment) => [
                    'id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'label' => $enrollment->enrollment_no.' - '.$enrollment->student?->student_no.' '.$enrollment->student?->last_name.', '.$enrollment->student?->first_name.' ('.(($enrollment->term?->schoolYear?->school_year ? $enrollment->term->schoolYear->school_year.' - ' : '').$enrollment->term?->term_name).')',
                ])
                ->values(),
            'feeTypes' => FeeType::query()
                ->where('status', 'Active')
                ->orderBy('fee_name')
                ->get(['id', 'fee_code', 'fee_name', 'fee_category']),
        ];
    }

    private function nextNumber(string $prefix, string $table, string $column): string
    {
        $prefix = trim($prefix) !== '' ? trim($prefix) : 'AC';
        $year = now()->format('Y');
        $like = "{$prefix}-{$year}-%";
        $latest = DB::table($table)->where($column, 'like', $like)->orderByDesc($column)->value($column);
        $next = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return "{$prefix}-{$year}-".str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function payload(BillingHeader $billing): array
    {
        return [
            'id' => $billing->id,
            'billing_no' => $billing->billing_no,
            'enrollment_header_id' => $billing->enrollment_header_id,
            'student' => $billing->student ? [
                'id' => $billing->student->id,
                'student_no' => $billing->student->student_no,
                'name' => trim($billing->student->last_name.', '.$billing->student->first_name.' '.$billing->student->middle_name),
            ] : null,
            'enrollment' => $billing->enrollment ? [
                'id' => $billing->enrollment->id,
                'enrollment_no' => $billing->enrollment->enrollment_no,
                'term' => ($billing->enrollment->term?->schoolYear?->school_year ? $billing->enrollment->term->schoolYear->school_year.' - ' : '').$billing->enrollment->term?->term_name,
            ] : null,
            'billing_date' => $billing->billing_date?->format('Y-m-d'),
            'total_amount' => $billing->total_amount,
            'paid_amount' => $billing->paid_amount,
            'balance_amount' => $billing->balance_amount,
            'status' => $billing->status,
            'remarks' => $billing->remarks,
            'items' => $billing->items->map(fn ($item) => [
                'id' => $item->id,
                'fee_type_id' => $item->fee_type_id,
                'description' => $item->description,
                'amount' => $item->amount,
            ])->values()->all(),
            'payments' => $billing->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'payment_no' => $payment->payment_no,
                'payment_date' => $payment->payment_date?->format('Y-m-d'),
                'amount' => $payment->amount,
                'payment_method' => $payment->payment_method,
                'reference_no' => $payment->reference_no,
                'status' => $payment->status,
                'remarks' => $payment->remarks,
            ])->values()->all(),
        ];
    }
}
