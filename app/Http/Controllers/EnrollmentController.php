<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\EnrollmentHeader;
use App\Models\Program;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $enrollments = EnrollmentHeader::query()
            ->with(['student', 'term.schoolYear', 'program', 'section'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query
                    ->where('enrollment_no', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($student) => $student
                        ->where('student_no', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString()
            ->through(fn (EnrollmentHeader $enrollment) => $this->payload($enrollment));

        return Inertia::render('Enrollment/Index', [
            'enrollments' => $enrollments,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(SettingsService $settings): Response
    {
        return Inertia::render('Enrollment/Form', [
            'enrollment' => null,
            'options' => $this->options(),
            'nextEnrollmentNo' => $this->nextNumber($settings->get('prefix_enrollment')),
        ]);
    }

    public function store(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $this->validated($request, $settings);

        $enrollment = DB::transaction(function () use ($data, $request) {
            $subjects = Subject::query()->whereIn('id', $data['subject_ids'])->get()->keyBy('id');
            $totalUnits = $subjects->sum(fn (Subject $subject) => (float) $subject->units);

            $enrollment = EnrollmentHeader::create($data['header'] + [
                'total_units' => $totalUnits,
                'created_by' => $request->user()->id,
            ]);

            $this->syncSubjects($enrollment, $subjects);

            return $enrollment;
        });

        return redirect()
            ->route('enrollment.edit', $enrollment)
            ->with('success', 'Enrollment posted successfully.');
    }

    public function edit(EnrollmentHeader $enrollment): Response
    {
        return Inertia::render('Enrollment/Form', [
            'enrollment' => $this->payload($enrollment->load(['student', 'term.schoolYear', 'program', 'section', 'subjects.subject'])),
            'options' => $this->options(),
            'nextEnrollmentNo' => null,
        ]);
    }

    public function update(Request $request, EnrollmentHeader $enrollment, SettingsService $settings): RedirectResponse
    {
        abort_if($enrollment->status === 'Cancelled', 422, 'Cancelled enrollments cannot be edited.');

        $data = $this->validated($request, $settings, $enrollment);

        DB::transaction(function () use ($enrollment, $data, $request) {
            $subjects = Subject::query()->whereIn('id', $data['subject_ids'])->get()->keyBy('id');
            $totalUnits = $subjects->sum(fn (Subject $subject) => (float) $subject->units);

            $enrollment->update($data['header'] + [
                'total_units' => $totalUnits,
                'updated_by' => $request->user()->id,
            ]);

            $this->syncSubjects($enrollment, $subjects);
        });

        return redirect()
            ->route('enrollment.edit', $enrollment)
            ->with('success', 'Enrollment updated successfully.');
    }

    public function cancel(Request $request, EnrollmentHeader $enrollment): RedirectResponse
    {
        abort_if($enrollment->status === 'Cancelled', 422, 'Enrollment is already cancelled.');

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $enrollment->update([
            'status' => 'Cancelled',
            'remarks' => $validated['remarks'] ?? $enrollment->remarks,
            'updated_by' => $request->user()->id,
        ]);

        $enrollment->subjects()->update(['status' => 'Cancelled']);

        return redirect()
            ->route('enrollment.index')
            ->with('success', 'Enrollment cancelled successfully.');
    }

    private function validated(Request $request, SettingsService $settings, ?EnrollmentHeader $enrollment = null): array
    {
        $validated = $request->validate([
            'enrollment_no' => ['nullable', 'string', 'max:30', Rule::unique('enrollment_headers', 'enrollment_no')->ignore($enrollment)],
            'student_id' => ['required', 'exists:students,id'],
            'term_id' => ['required', 'exists:terms,id'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'enrollment_date' => ['required', 'date'],
            'year_level' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['Draft', 'Enrolled'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
        ]);

        $hasExisting = EnrollmentHeader::query()
            ->where('student_id', $validated['student_id'])
            ->where('term_id', $validated['term_id'])
            ->where('status', '!=', 'Cancelled')
            ->when($enrollment, fn ($query) => $query->whereKeyNot($enrollment->id))
            ->exists();

        if ($hasExisting) {
            throw ValidationException::withMessages([
                'student_id' => 'This student already has an active enrollment for the selected term.',
            ]);
        }

        $header = collect($validated)
            ->only([
                'enrollment_no',
                'student_id',
                'term_id',
                'program_id',
                'section_id',
                'enrollment_date',
                'year_level',
                'status',
                'remarks',
            ])
            ->all();

        $header['enrollment_no'] = $header['enrollment_no'] ?: $this->nextNumber($settings->get('prefix_enrollment'));

        return [
            'header' => $header,
            'subject_ids' => array_values(array_unique($validated['subject_ids'])),
        ];
    }

    private function syncSubjects(EnrollmentHeader $enrollment, $subjects): void
    {
        $enrollment->subjects()->delete();

        foreach ($subjects as $subject) {
            $enrollment->subjects()->create([
                'subject_id' => $subject->id,
                'units' => $subject->units,
                'status' => $enrollment->status,
            ]);
        }
    }

    private function options(): array
    {
        return [
            'students' => Student::query()
                ->where('status', 'Active')
                ->orderBy('last_name')
                ->get(['id', 'student_no', 'first_name', 'middle_name', 'last_name']),
            'terms' => Term::query()
                ->with('schoolYear')
                ->where('status', 'Open')
                ->orderByDesc('start_date')
                ->get()
                ->map(fn (Term $term) => [
                    'id' => $term->id,
                    'label' => ($term->schoolYear?->school_year ? $term->schoolYear->school_year.' - ' : '').$term->term_name,
                ])
                ->values(),
            'programs' => Program::query()
                ->where('status', 'Active')
                ->orderBy('program_name')
                ->get(['id', 'program_code', 'program_name']),
            'sections' => Section::query()
                ->with('program')
                ->where('status', 'Active')
                ->orderBy('section_code')
                ->get()
                ->map(fn (Section $section) => [
                    'id' => $section->id,
                    'program_id' => $section->program_id,
                    'label' => $section->section_code.' - '.$section->section_name,
                ])
                ->values(),
            'subjects' => Subject::query()
                ->where('status', 'Active')
                ->orderBy('subject_code')
                ->get(['id', 'subject_code', 'subject_name', 'units', 'subject_type']),
            'schoolYears' => SchoolYear::query()
                ->where('status', 'Open')
                ->orderByDesc('school_year')
                ->get(['id', 'school_year']),
        ];
    }

    private function nextNumber(string $prefix): string
    {
        $prefix = trim($prefix) !== '' ? trim($prefix) : 'ENR';
        $year = now()->format('Y');
        $like = "{$prefix}-{$year}-%";
        $latest = DB::table('enrollment_headers')->where('enrollment_no', 'like', $like)->orderByDesc('enrollment_no')->value('enrollment_no');
        $next = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return "{$prefix}-{$year}-".str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function payload(EnrollmentHeader $enrollment): array
    {
        $scheduleMap = $this->scheduleMap($enrollment);

        return [
            'id' => $enrollment->id,
            'enrollment_no' => $enrollment->enrollment_no,
            'student_id' => $enrollment->student_id,
            'student' => $enrollment->student ? [
                'id' => $enrollment->student->id,
                'student_no' => $enrollment->student->student_no,
                'name' => trim($enrollment->student->last_name.', '.$enrollment->student->first_name.' '.$enrollment->student->middle_name),
            ] : null,
            'term_id' => $enrollment->term_id,
            'term' => $enrollment->term ? [
                'id' => $enrollment->term->id,
                'label' => ($enrollment->term->schoolYear?->school_year ? $enrollment->term->schoolYear->school_year.' - ' : '').$enrollment->term->term_name,
            ] : null,
            'program_id' => $enrollment->program_id,
            'program' => $enrollment->program ? [
                'id' => $enrollment->program->id,
                'label' => $enrollment->program->program_code.' - '.$enrollment->program->program_name,
            ] : null,
            'section_id' => $enrollment->section_id,
            'section' => $enrollment->section ? [
                'id' => $enrollment->section->id,
                'label' => $enrollment->section->section_code.' - '.$enrollment->section->section_name,
            ] : null,
            'enrollment_date' => $enrollment->enrollment_date?->format('Y-m-d'),
            'year_level' => $enrollment->year_level,
            'total_units' => $enrollment->total_units,
            'status' => $enrollment->status,
            'remarks' => $enrollment->remarks,
            'subject_ids' => $enrollment->subjects->pluck('subject_id')->values()->all(),
            'subjects' => $enrollment->subjects->map(fn ($line) => [
                'id' => $line->id,
                'subject_id' => $line->subject_id,
                'subject_code' => $line->subject?->subject_code,
                'subject_name' => $line->subject?->subject_name,
                'units' => $line->units,
                'status' => $line->status,
                'schedule' => $scheduleMap[$line->subject_id] ?? [],
            ])->values()->all(),
        ];
    }

    private function scheduleMap(EnrollmentHeader $enrollment): array
    {
        if (! $enrollment->term_id || ! $enrollment->section_id) {
            return [];
        }

        return ClassSchedule::query()
            ->with(['faculty', 'room'])
            ->where('term_id', $enrollment->term_id)
            ->where('section_id', $enrollment->section_id)
            ->where('status', 'Active')
            ->whereIn('subject_id', $enrollment->subjects->pluck('subject_id'))
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END")
            ->orderBy('start_time')
            ->get()
            ->groupBy('subject_id')
            ->map(fn ($schedules) => $schedules->map(fn (ClassSchedule $schedule) => [
                'day' => $schedule->day_of_week,
                'time' => $schedule->start_time?->format('g:i A').' - '.$schedule->end_time?->format('g:i A'),
                'room' => $schedule->room?->room_code,
                'faculty' => $schedule->faculty?->full_name,
            ])->values()->all())
            ->all();
    }
}
