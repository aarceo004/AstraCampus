<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\AttendanceSession;
use App\Models\BillingHeader;
use App\Models\EnrollmentHeader;
use App\Models\GradeSheet;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    private const TYPES = [
        'overview' => 'Overview',
        'students' => 'Student Master List',
        'enrollment' => 'Enrollment Report',
        'billing' => 'Billing & Collection Report',
        'attendance' => 'Attendance Report',
        'grades' => 'Grades Report',
    ];

    public function index(Request $request, SettingsService $settingsService, ?string $type = null): Response
    {
        $allowedTypes = $this->allowedReportTypes($request->user());
        abort_if($allowedTypes === [], 403);

        $type = $type ?: $request->query('type', array_key_first($allowedTypes));
        abort_unless(array_key_exists($type, self::TYPES), 404);
        abort_unless(array_key_exists($type, $allowedTypes), 403);

        $filters = [
            'type' => $type,
            'search' => trim((string) $request->query('search', '')),
            'status' => trim((string) $request->query('status', '')),
            'term_id' => trim((string) $request->query('term_id', '')),
            'section_id' => trim((string) $request->query('section_id', '')),
            'subject_id' => trim((string) $request->query('subject_id', '')),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
        ];

        $previewLimit = $settingsService->rowsPerPage();

        $payload = match ($type) {
            'students' => $this->studentsReport($filters, $previewLimit),
            'enrollment' => $this->enrollmentReport($filters, $previewLimit),
            'billing' => $this->billingReport($filters, $previewLimit),
            'attendance' => $this->attendanceReport($filters, $previewLimit),
            'grades' => $this->gradesReport($filters, $previewLimit),
            default => $this->overviewReport($request->user(), array_keys($allowedTypes)),
        };

        return Inertia::render('Reports/Index', [
            'reportTypes' => collect($allowedTypes)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'report' => [
                'type' => $type,
                'title' => self::TYPES[$type],
                'preview_limit' => $previewLimit,
                ...$payload,
            ],
            'filters' => $filters,
            'options' => $this->options(),
        ]);
    }

    private function allowedReportTypes(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return match ($user->role) {
            User::ROLE_ADMIN => self::TYPES,
            User::ROLE_REGISTRAR => collect(self::TYPES)->only(['overview', 'students', 'enrollment', 'attendance', 'grades'])->all(),
            User::ROLE_CASHIER => collect(self::TYPES)->only(['overview', 'billing'])->all(),
            User::ROLE_FACULTY => collect(self::TYPES)->only(['overview', 'attendance', 'grades'])->all(),
            default => [],
        };
    }

    private function overviewReport(?User $user, array $allowedTypes): array
    {
        $rows = [];
        $summary = [];
        $canSee = fn (string $type): bool => in_array($type, $allowedTypes, true);
        $canSeeAdmissions = $user?->role === User::ROLE_ADMIN || $user?->role === User::ROLE_REGISTRAR;

        if ($canSeeAdmissions) {
            $pendingApplicants = Applicant::query()->whereIn('status', ['Pending', 'For Review'])->count();
            $summary['Pending Applicants'] = $pendingApplicants;
            $rows[] = ['module' => 'Admissions', 'metric' => 'Pending / For Review Applicants', 'value' => $pendingApplicants];
        }

        if ($canSee('students')) {
            $activeStudents = Student::query()->where('status', 'Active')->count();
            $summary['Active Students'] = $activeStudents;
            $rows[] = ['module' => 'Students', 'metric' => 'Active Students', 'value' => $activeStudents];
        }

        if ($canSee('enrollment')) {
            $activeEnrollments = EnrollmentHeader::query()->where('status', 'Enrolled')->count();
            $summary['Active Enrollments'] = $activeEnrollments;
            $rows[] = ['module' => 'Enrollment', 'metric' => 'Active Enrollments', 'value' => $activeEnrollments];
        }

        if ($canSee('billing')) {
            $outstandingBalance = $this->money(BillingHeader::query()->where('status', '!=', 'Void')->sum('balance_amount'));
            $summary['Outstanding Balance'] = $outstandingBalance;
            $rows[] = ['module' => 'Billing', 'metric' => 'Outstanding Balance', 'value' => $outstandingBalance];
        }

        if ($canSee('attendance')) {
            $attendanceSheets = AttendanceSession::query()->count();
            $summary['Attendance Sheets'] = $attendanceSheets;
            $rows[] = ['module' => 'Attendance', 'metric' => 'Attendance Sheets Posted', 'value' => $attendanceSheets];
        }

        if ($canSee('grades')) {
            $submittedGradeSheets = GradeSheet::query()->where('status', 'Submitted')->count();
            $summary['Submitted Grade Sheets'] = $submittedGradeSheets;
            $rows[] = ['module' => 'Grades', 'metric' => 'Submitted Grade Sheets', 'value' => $submittedGradeSheets];
        }

        return [
            'summary' => $summary,
            'columns' => [
                ['key' => 'module', 'label' => 'Module'],
                ['key' => 'metric', 'label' => 'Metric'],
                ['key' => 'value', 'label' => 'Value', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    private function studentsReport(array $filters, int $previewLimit): array
    {
        $query = Student::query()
            ->with('contacts')
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn ($query) => $query
                ->where('student_no', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")))
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status));

        $rows = (clone $query)->orderBy('last_name')->limit($previewLimit)->get()->map(fn (Student $student) => [
            'student_no' => $student->student_no,
            'name' => trim($student->last_name.', '.$student->first_name.' '.$student->middle_name),
            'contact' => $student->contacts->firstWhere('is_primary', true)?->mobile_no ?? $student->contacts->firstWhere('is_primary', true)?->email ?? '-',
            'type' => $student->student_type,
            'status' => $student->status,
        ])->all();

        return [
            'summary' => [
                'Total Matching Students' => (clone $query)->count(),
                'Active Students' => Student::query()->where('status', 'Active')->count(),
                'Inactive / Other Status' => Student::query()->where('status', '!=', 'Active')->count(),
            ],
            'columns' => [
                ['key' => 'student_no', 'label' => 'Student No.'],
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'contact', 'label' => 'Contact'],
                ['key' => 'type', 'label' => 'Type'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
        ];
    }

    private function enrollmentReport(array $filters, int $previewLimit): array
    {
        $query = EnrollmentHeader::query()
            ->with(['student', 'term.schoolYear', 'program', 'section'])
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn ($query) => $query
                ->where('enrollment_no', 'like', "%{$search}%")
                ->orWhereHas('student', fn ($student) => $student->where('student_no', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))))
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['term_id'], fn (Builder $query, string $termId) => $query->where('term_id', $termId))
            ->when($filters['section_id'], fn (Builder $query, string $sectionId) => $query->where('section_id', $sectionId))
            ->when($filters['date_from'], fn (Builder $query, string $date) => $query->whereDate('enrollment_date', '>=', $date))
            ->when($filters['date_to'], fn (Builder $query, string $date) => $query->whereDate('enrollment_date', '<=', $date));

        $rows = (clone $query)->latest()->limit($previewLimit)->get()->map(fn (EnrollmentHeader $enrollment) => [
            'enrollment_no' => $enrollment->enrollment_no,
            'student' => trim($enrollment->student?->last_name.', '.$enrollment->student?->first_name),
            'term' => ($enrollment->term?->schoolYear?->school_year ? $enrollment->term->schoolYear->school_year.' - ' : '').$enrollment->term?->term_name,
            'program' => $enrollment->program?->program_code ?? '-',
            'section' => $enrollment->section?->section_code ?? '-',
            'units' => $enrollment->total_units,
            'status' => $enrollment->status,
        ])->all();

        return [
            'summary' => [
                'Matching Enrollments' => (clone $query)->count(),
                'Total Units' => number_format((float) (clone $query)->sum('total_units'), 2),
                'Active Enrollments' => EnrollmentHeader::query()->where('status', 'Enrolled')->count(),
            ],
            'columns' => [
                ['key' => 'enrollment_no', 'label' => 'Enrollment No.'],
                ['key' => 'student', 'label' => 'Student'],
                ['key' => 'term', 'label' => 'Term'],
                ['key' => 'program', 'label' => 'Program'],
                ['key' => 'section', 'label' => 'Section'],
                ['key' => 'units', 'label' => 'Units', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
        ];
    }

    private function billingReport(array $filters, int $previewLimit): array
    {
        $query = BillingHeader::query()
            ->with(['student', 'enrollment.term.schoolYear'])
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn ($query) => $query
                ->where('billing_no', 'like', "%{$search}%")
                ->orWhereHas('student', fn ($student) => $student->where('student_no', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))))
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['date_from'], fn (Builder $query, string $date) => $query->whereDate('billing_date', '>=', $date))
            ->when($filters['date_to'], fn (Builder $query, string $date) => $query->whereDate('billing_date', '<=', $date));

        $rows = (clone $query)->latest()->limit($previewLimit)->get()->map(fn (BillingHeader $billing) => [
            'billing_no' => $billing->billing_no,
            'student' => trim($billing->student?->last_name.', '.$billing->student?->first_name),
            'term' => ($billing->enrollment?->term?->schoolYear?->school_year ? $billing->enrollment->term->schoolYear->school_year.' - ' : '').$billing->enrollment?->term?->term_name,
            'assessment' => $this->money($billing->total_amount),
            'paid' => $this->money($billing->paid_amount),
            'balance' => $this->money($billing->balance_amount),
            'status' => $billing->status,
        ])->all();

        return [
            'summary' => [
                'Assessment Total' => $this->money((clone $query)->sum('total_amount')),
                'Paid Total' => $this->money((clone $query)->sum('paid_amount')),
                'Outstanding Balance' => $this->money((clone $query)->sum('balance_amount')),
            ],
            'columns' => [
                ['key' => 'billing_no', 'label' => 'Billing No.'],
                ['key' => 'student', 'label' => 'Student'],
                ['key' => 'term', 'label' => 'Term'],
                ['key' => 'assessment', 'label' => 'Assessment', 'align' => 'right'],
                ['key' => 'paid', 'label' => 'Paid', 'align' => 'right'],
                ['key' => 'balance', 'label' => 'Balance', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
        ];
    }

    private function attendanceReport(array $filters, int $previewLimit): array
    {
        $query = AttendanceSession::query()
            ->with(['term.schoolYear', 'section', 'subject', 'details'])
            ->when($filters['term_id'], fn (Builder $query, string $termId) => $query->where('term_id', $termId))
            ->when($filters['section_id'], fn (Builder $query, string $sectionId) => $query->where('section_id', $sectionId))
            ->when($filters['subject_id'], fn (Builder $query, string $subjectId) => $query->where('subject_id', $subjectId))
            ->when($filters['date_from'], fn (Builder $query, string $date) => $query->whereDate('attendance_date', '>=', $date))
            ->when($filters['date_to'], fn (Builder $query, string $date) => $query->whereDate('attendance_date', '<=', $date));

        $sessions = (clone $query)->latest('attendance_date')->limit($previewLimit)->get();
        $rows = $sessions->map(fn (AttendanceSession $session) => [
            'date' => $session->attendance_date?->format('Y-m-d'),
            'term' => ($session->term?->schoolYear?->school_year ? $session->term->schoolYear->school_year.' - ' : '').$session->term?->term_name,
            'section' => $session->section?->section_code ?? '-',
            'subject' => $session->subject?->subject_code ?? '-',
            'present' => $session->details->where('status', 'Present')->count(),
            'absent' => $session->details->where('status', 'Absent')->count(),
            'late' => $session->details->where('status', 'Late')->count(),
            'excused' => $session->details->where('status', 'Excused')->count(),
        ])->all();

        return [
            'summary' => [
                'Attendance Sheets' => (clone $query)->count(),
                'Present Marks' => $sessions->sum(fn ($session) => $session->details->where('status', 'Present')->count()),
                'Absent Marks' => $sessions->sum(fn ($session) => $session->details->where('status', 'Absent')->count()),
            ],
            'columns' => [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'term', 'label' => 'Term'],
                ['key' => 'section', 'label' => 'Section'],
                ['key' => 'subject', 'label' => 'Subject'],
                ['key' => 'present', 'label' => 'Present', 'align' => 'right'],
                ['key' => 'absent', 'label' => 'Absent', 'align' => 'right'],
                ['key' => 'late', 'label' => 'Late', 'align' => 'right'],
                ['key' => 'excused', 'label' => 'Excused', 'align' => 'right'],
            ],
            'rows' => $rows,
        ];
    }

    private function gradesReport(array $filters, int $previewLimit): array
    {
        $query = GradeSheet::query()
            ->with(['term.schoolYear', 'section', 'subject', 'gradingPeriod', 'grades'])
            ->when($filters['term_id'], fn (Builder $query, string $termId) => $query->where('term_id', $termId))
            ->when($filters['section_id'], fn (Builder $query, string $sectionId) => $query->where('section_id', $sectionId))
            ->when($filters['subject_id'], fn (Builder $query, string $subjectId) => $query->where('subject_id', $subjectId))
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status));

        $sheets = (clone $query)->latest()->limit($previewLimit)->get();
        $rows = $sheets->map(fn (GradeSheet $sheet) => [
            'term' => ($sheet->term?->schoolYear?->school_year ? $sheet->term->schoolYear->school_year.' - ' : '').$sheet->term?->term_name,
            'section' => $sheet->section?->section_code ?? '-',
            'subject' => $sheet->subject?->subject_code ?? '-',
            'period' => $sheet->gradingPeriod?->period_name ?? '-',
            'passed' => $sheet->grades->where('remarks', 'Passed')->count(),
            'failed' => $sheet->grades->where('remarks', 'Failed')->count(),
            'incomplete' => $sheet->grades->where('remarks', 'Incomplete')->count(),
            'status' => $sheet->status,
        ])->all();

        return [
            'summary' => [
                'Grade Sheets' => (clone $query)->count(),
                'Submitted Sheets' => (clone $query)->where('status', 'Submitted')->count(),
                'Draft Sheets' => (clone $query)->where('status', 'Draft')->count(),
            ],
            'columns' => [
                ['key' => 'term', 'label' => 'Term'],
                ['key' => 'section', 'label' => 'Section'],
                ['key' => 'subject', 'label' => 'Subject'],
                ['key' => 'period', 'label' => 'Period'],
                ['key' => 'passed', 'label' => 'Passed', 'align' => 'right'],
                ['key' => 'failed', 'label' => 'Failed', 'align' => 'right'],
                ['key' => 'incomplete', 'label' => 'Incomplete', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
        ];
    }

    private function options(): array
    {
        return [
            'statuses' => [
                'students' => ['Active', 'Inactive', 'Dropped', 'Transferred', 'Graduated'],
                'enrollment' => ['Draft', 'Enrolled', 'Cancelled'],
                'billing' => ['Unpaid', 'Partial', 'Paid', 'Void'],
                'grades' => ['Draft', 'Submitted'],
            ],
            'terms' => Term::query()->with('schoolYear')->orderByDesc('start_date')->get()->map(fn (Term $term) => [
                'id' => $term->id,
                'label' => ($term->schoolYear?->school_year ? $term->schoolYear->school_year.' - ' : '').$term->term_name,
            ])->values(),
            'sections' => Section::query()->where('status', 'Active')->orderBy('section_code')->get(['id', 'section_code', 'section_name'])->map(fn (Section $section) => [
                'id' => $section->id,
                'label' => $section->section_code.' - '.$section->section_name,
            ])->values(),
            'subjects' => Subject::query()->where('status', 'Active')->orderBy('subject_code')->get(['id', 'subject_code', 'subject_name'])->map(fn (Subject $subject) => [
                'id' => $subject->id,
                'label' => $subject->subject_code.' - '.$subject->subject_name,
            ])->values(),
        ];
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2);
    }
}
