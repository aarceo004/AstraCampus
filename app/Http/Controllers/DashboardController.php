<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'today' => now()->format('F j, Y'),
            'role' => $user->role,
            'metrics' => $this->metrics($user),
            'attention' => $this->attention($user),
            'charts' => $this->charts($user),
        ]);
    }

    private function metrics(User $user): array
    {
        return match ($user->role) {
            User::ROLE_ADMIN => $this->adminMetrics(),
            User::ROLE_CASHIER => $this->cashierMetrics(),
            User::ROLE_FACULTY => $this->facultyMetrics(),
            User::ROLE_STUDENT => $this->studentMetrics($user),
            User::ROLE_PARENT => $this->parentMetrics($user),
            default => $this->registrarMetrics(),
        };
    }

    private function attention(User $user): array
    {
        $items = [];

        if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_REGISTRAR], true)) {
            $pendingApplicants = $this->countWhere('applicants', fn (Builder $query) => $query->where('status', 'Pending'));
            $importErrors = $this->countWhere('import_batches', fn (Builder $query) => $query->where('status', 'Has Errors'));

            if ($pendingApplicants > 0) {
                $items[] = ['label' => 'Pending admissions need review', 'value' => $pendingApplicants, 'href' => route('admissions.index')];
            }

            if ($importErrors > 0) {
                $items[] = ['label' => 'Import batches with validation errors', 'value' => $importErrors, 'href' => route('imports.index')];
            }
        }

        if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_CASHIER], true)) {
            $unpaid = $this->countWhere('billing_headers', fn (Builder $query) => $query->whereIn('status', ['Unpaid', 'Partial']));

            if ($unpaid > 0) {
                $items[] = ['label' => 'Accounts with unpaid or partial billing', 'value' => $unpaid, 'href' => route('billing.index')];
            }
        }

        if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_REGISTRAR, User::ROLE_FACULTY], true)) {
            $draftGrades = $this->countWhere('grade_sheets', fn (Builder $query) => $query->where('status', 'Draft'));

            if ($draftGrades > 0) {
                $items[] = ['label' => 'Draft grade sheets pending submission', 'value' => $draftGrades, 'href' => route('grades.index')];
            }
        }

        return $items;
    }

    private function charts(User $user): array
    {
        return match ($user->role) {
            User::ROLE_ADMIN => [
                $this->statusChart('Student Status Breakdown', 'students', 'status'),
                $this->statusChart('Admissions Pipeline', 'applicants', 'status'),
                $this->termEnrollmentChart(),
                $this->billingChart(),
                $this->statusChart('Attendance Status Breakdown', 'attendance_details', 'status'),
                $this->statusChart('Grade Sheet Status', 'grade_sheets', 'status'),
            ],
            User::ROLE_CASHIER => [
                $this->billingChart(),
                $this->statusChart('Billing Status Breakdown', 'billing_headers', 'status'),
            ],
            User::ROLE_FACULTY => [
                $this->statusChart('Attendance Status Breakdown', 'attendance_details', 'status'),
                $this->statusChart('Grade Sheet Status', 'grade_sheets', 'status'),
            ],
            User::ROLE_REGISTRAR => [
                $this->statusChart('Student Status Breakdown', 'students', 'status'),
                $this->statusChart('Admissions Pipeline', 'applicants', 'status'),
                $this->termEnrollmentChart(),
            ],
            default => [],
        };
    }

    private function statusChart(string $title, string $table, string $column): array
    {
        $items = [];

        if (Schema::hasTable($table)) {
            $items = DB::table($table)
                ->select($column.' as label', DB::raw('count(*) as value'))
                ->groupBy($column)
                ->orderByDesc('value')
                ->get()
                ->map(fn ($row) => [
                    'label' => (string) ($row->label ?: 'Unspecified'),
                    'value' => (int) $row->value,
                ])
                ->values()
                ->all();
        }

        return [
            'title' => $title,
            'type' => 'bar',
            'items' => $this->withPercentages($items),
        ];
    }

    private function termEnrollmentChart(): array
    {
        $items = [];

        if (Schema::hasTable('enrollment_headers') && Schema::hasTable('terms')) {
            $items = DB::table('enrollment_headers')
                ->leftJoin('terms', 'terms.id', '=', 'enrollment_headers.term_id')
                ->select(DB::raw("coalesce(terms.term_name, 'No Term') as label"), DB::raw('count(*) as value'))
                ->groupBy('terms.term_name')
                ->orderByDesc('value')
                ->limit(6)
                ->get()
                ->map(fn ($row) => [
                    'label' => (string) $row->label,
                    'value' => (int) $row->value,
                ])
                ->values()
                ->all();
        }

        return [
            'title' => 'Enrollment by Term',
            'type' => 'bar',
            'items' => $this->withPercentages($items),
        ];
    }

    private function billingChart(): array
    {
        $paid = $this->sumTable('billing_headers', 'paid_amount');
        $balance = $this->sumTable('billing_headers', 'balance_amount');

        return [
            'title' => 'Collection vs Balance',
            'type' => 'bar',
            'items' => $this->withPercentages([
                ['label' => 'Paid', 'value' => round($paid, 2), 'display' => $this->money($paid)],
                ['label' => 'Balance', 'value' => round($balance, 2), 'display' => $this->money($balance)],
            ]),
        ];
    }

    private function withPercentages(array $items): array
    {
        $max = collect($items)->max('value') ?: 0;

        return collect($items)
            ->map(fn ($item) => [
                ...$item,
                'display' => $item['display'] ?? (string) $item['value'],
                'percent' => $max > 0 ? max(4, round(((float) $item['value'] / (float) $max) * 100)) : 0,
            ])
            ->values()
            ->all();
    }

    private function adminMetrics(): array
    {
        return [
            ['label' => 'Total Students', 'value' => $this->countTable('students'), 'hint' => 'All student records', 'href' => route('students.index'), 'group' => 'Student Records'],
            ['label' => 'Active Students', 'value' => $this->countWhere('students', fn (Builder $query) => $query->where('status', 'Active')), 'hint' => 'Currently active', 'href' => route('students.index'), 'group' => 'Student Records'],
            ['label' => 'Pending Applicants', 'value' => $this->countWhere('applicants', fn (Builder $query) => $query->where('status', 'Pending')), 'hint' => 'Admissions review queue', 'href' => route('admissions.index'), 'group' => 'Admissions'],
            ['label' => 'Enrollment Records', 'value' => $this->countTable('enrollment_headers'), 'hint' => 'All term enrollments', 'href' => route('enrollment.index'), 'group' => 'Enrollment'],
            ['label' => 'Subjects', 'value' => $this->countTable('subjects'), 'hint' => 'Subject master records', 'href' => route('academic-setup.index'), 'group' => 'Academic Setup'],
            ['label' => 'Sections', 'value' => $this->countTable('sections'), 'hint' => 'Section master records', 'href' => route('academic-setup.index'), 'group' => 'Academic Setup'],
            ['label' => 'Billing Assessments', 'value' => $this->countTable('billing_headers'), 'hint' => 'Total billing records', 'href' => route('billing.index'), 'group' => 'Finance'],
            ['label' => 'Collections Today', 'value' => $this->money($this->sumWhere('payments', 'amount', fn (Builder $query) => $query->whereDate('payment_date', today())->where('status', 'Posted'))), 'hint' => 'Posted payments today', 'href' => route('billing.index'), 'group' => 'Finance'],
            ['label' => 'Outstanding Balance', 'value' => $this->money($this->sumTable('billing_headers', 'balance_amount')), 'hint' => 'Total open receivables', 'href' => route('billing.index'), 'group' => 'Finance'],
            ['label' => 'Attendance Sessions', 'value' => $this->countTable('attendance_sessions'), 'hint' => 'All encoded sessions', 'href' => route('attendance.index'), 'group' => 'Academic Operations'],
            ['label' => 'Grade Sheets', 'value' => $this->countTable('grade_sheets'), 'hint' => 'All grade sheets', 'href' => route('grades.index'), 'group' => 'Academic Operations'],
            ['label' => 'Import Errors', 'value' => $this->countWhere('import_batches', fn (Builder $query) => $query->where('status', 'Has Errors')), 'hint' => 'Batches needing correction', 'href' => route('imports.index'), 'group' => 'System Operations'],
        ];
    }

    private function registrarMetrics(): array
    {
        return [
            ['label' => 'Total Students', 'value' => $this->countTable('students'), 'hint' => 'All student records', 'href' => route('students.index')],
            ['label' => 'Active Students', 'value' => $this->countWhere('students', fn (Builder $query) => $query->where('status', 'Active')), 'hint' => 'Currently active', 'href' => route('students.index')],
            ['label' => 'Pending Applicants', 'value' => $this->countWhere('applicants', fn (Builder $query) => $query->where('status', 'Pending')), 'hint' => 'Admissions review queue', 'href' => route('admissions.index')],
            ['label' => 'Enrollment Records', 'value' => $this->countTable('enrollment_headers'), 'hint' => 'All term enrollments', 'href' => route('enrollment.index')],
            ['label' => 'Outstanding Balance', 'value' => $this->money($this->sumTable('billing_headers', 'balance_amount')), 'hint' => 'Total open receivables', 'href' => null],
            ['label' => 'Import Errors', 'value' => $this->countWhere('import_batches', fn (Builder $query) => $query->where('status', 'Has Errors')), 'hint' => 'Batches needing correction', 'href' => route('imports.index')],
        ];
    }

    private function cashierMetrics(): array
    {
        return [
            ['label' => 'Assessments', 'value' => $this->countTable('billing_headers'), 'hint' => 'Total billing records', 'href' => route('billing.index')],
            ['label' => 'Collections Today', 'value' => $this->money($this->sumWhere('payments', 'amount', fn (Builder $query) => $query->whereDate('payment_date', today())->where('status', 'Posted'))), 'hint' => 'Posted payments today', 'href' => route('billing.index')],
            ['label' => 'Outstanding Balance', 'value' => $this->money($this->sumTable('billing_headers', 'balance_amount')), 'hint' => 'Total receivables', 'href' => route('billing.index')],
            ['label' => 'Unpaid / Partial', 'value' => $this->countWhere('billing_headers', fn (Builder $query) => $query->whereIn('status', ['Unpaid', 'Partial'])), 'hint' => 'Accounts needing collection', 'href' => route('billing.index')],
        ];
    }

    private function facultyMetrics(): array
    {
        return [
            ['label' => 'Attendance Sessions', 'value' => $this->countTable('attendance_sessions'), 'hint' => 'All encoded sessions', 'href' => route('attendance.index')],
            ['label' => 'Sessions Today', 'value' => $this->countWhere('attendance_sessions', fn (Builder $query) => $query->whereDate('attendance_date', today())), 'hint' => 'For today', 'href' => route('attendance.index')],
            ['label' => 'Grade Sheets', 'value' => $this->countTable('grade_sheets'), 'hint' => 'All grade sheets', 'href' => route('grades.index')],
            ['label' => 'Draft Grades', 'value' => $this->countWhere('grade_sheets', fn (Builder $query) => $query->where('status', 'Draft')), 'hint' => 'Pending submission', 'href' => route('grades.index')],
        ];
    }

    private function studentMetrics(User $user): array
    {
        $studentId = $this->valueWhere('students', 'id', fn (Builder $query) => $query->where('portal_user_id', $user->id));

        if (! $studentId) {
            return [
                ['label' => 'Portal Link', 'value' => 'Pending', 'hint' => 'Ask admin to link student record', 'href' => route('portal.student')],
            ];
        }

        return [
            ['label' => 'Enrollment', 'value' => $this->valueWhere('enrollment_headers', 'status', fn (Builder $query) => $query->where('student_id', $studentId)->latest('enrollment_date')) ?: '-', 'hint' => 'Latest term status', 'href' => route('portal.student')],
            ['label' => 'Balance', 'value' => $this->money($this->sumWhere('billing_headers', 'balance_amount', fn (Builder $query) => $query->where('student_id', $studentId))), 'hint' => 'Current open balance', 'href' => route('portal.student')],
            ['label' => 'Attendance Marks', 'value' => $this->countWhere('attendance_details', fn (Builder $query) => $query->where('student_id', $studentId)), 'hint' => 'Recorded attendance entries', 'href' => route('portal.student')],
            ['label' => 'Posted Grades', 'value' => $this->countWhere('grades', fn (Builder $query) => $query->where('student_id', $studentId)), 'hint' => 'Grade entries', 'href' => route('portal.student')],
        ];
    }

    private function parentMetrics(User $user): array
    {
        $studentIds = [];

        if (Schema::hasTable('guardians')) {
            $studentIds = DB::table('guardians')
                ->where('portal_user_id', $user->id)
                ->pluck('student_id')
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        if ($studentIds === []) {
            return [
                ['label' => 'Linked Students', 'value' => 0, 'hint' => 'Ask admin to link guardian record', 'href' => route('portal.parent')],
            ];
        }

        return [
            ['label' => 'Linked Students', 'value' => count($studentIds), 'hint' => 'Authorized records', 'href' => route('portal.parent')],
            ['label' => 'Total Balance', 'value' => $this->money($this->sumWhere('billing_headers', 'balance_amount', fn (Builder $query) => $query->whereIn('student_id', $studentIds))), 'hint' => 'Across linked students', 'href' => route('portal.parent')],
            ['label' => 'Attendance Marks', 'value' => $this->countWhere('attendance_details', fn (Builder $query) => $query->whereIn('student_id', $studentIds)), 'hint' => 'Recorded entries', 'href' => route('portal.parent')],
            ['label' => 'Posted Grades', 'value' => $this->countWhere('grades', fn (Builder $query) => $query->whereIn('student_id', $studentIds)), 'hint' => 'Grade entries', 'href' => route('portal.parent')],
        ];
    }

    private function countTable(string $table): int
    {
        return Schema::hasTable($table) ? DB::table($table)->count() : 0;
    }

    private function countWhere(string $table, callable $callback): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);
        $callback($query);

        return $query->count();
    }

    private function sumTable(string $table, string $column): float
    {
        return Schema::hasTable($table) ? (float) DB::table($table)->sum($column) : 0.0;
    }

    private function sumWhere(string $table, string $column, callable $callback): float
    {
        if (! Schema::hasTable($table)) {
            return 0.0;
        }

        $query = DB::table($table);
        $callback($query);

        return (float) $query->sum($column);
    }

    private function valueWhere(string $table, string $column, callable $callback): mixed
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        $query = DB::table($table);
        $callback($query);

        return $query->value($column);
    }

    private function money(float $amount): string
    {
        return 'PHP '.number_format($amount, 2);
    }
}
