<?php

namespace App\Http\Controllers;

use App\Models\EnrollmentHeader;
use App\Models\GradeSheet;
use App\Models\GradingPeriod;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GradeController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'term_id' => $request->query('term_id', ''),
            'section_id' => $request->query('section_id', ''),
            'subject_id' => $request->query('subject_id', ''),
            'grading_period_id' => $request->query('grading_period_id', ''),
        ];

        $sheet = null;
        $students = [];

        if ($filters['term_id'] && $filters['subject_id'] && $filters['grading_period_id']) {
            $sheet = GradeSheet::query()
                ->with('grades')
                ->where('term_id', $filters['term_id'])
                ->where('subject_id', $filters['subject_id'])
                ->where('grading_period_id', $filters['grading_period_id'])
                ->where(function ($query) use ($filters) {
                    $filters['section_id']
                        ? $query->where('section_id', $filters['section_id'])
                        : $query->whereNull('section_id');
                })
                ->first();

            $grades = $sheet?->grades?->keyBy('student_id') ?? collect();

            $students = EnrollmentHeader::query()
                ->with('student')
                ->where('status', 'Enrolled')
                ->where('term_id', $filters['term_id'])
                ->when($filters['section_id'], fn ($query) => $query->where('section_id', $filters['section_id']))
                ->whereHas('subjects', fn ($query) => $query->where('subject_id', $filters['subject_id'])->where('status', 'Enrolled'))
                ->get()
                ->sortBy(fn (EnrollmentHeader $enrollment) => $enrollment->student?->last_name.' '.$enrollment->student?->first_name)
                ->map(fn (EnrollmentHeader $enrollment) => [
                    'student_id' => $enrollment->student_id,
                    'enrollment_header_id' => $enrollment->id,
                    'student_no' => $enrollment->student?->student_no,
                    'name' => trim($enrollment->student?->last_name.', '.$enrollment->student?->first_name.' '.$enrollment->student?->middle_name),
                    'grade' => $grades->get($enrollment->student_id)?->grade,
                    'remarks' => $grades->get($enrollment->student_id)?->remarks ?? 'Incomplete',
                    'notes' => $grades->get($enrollment->student_id)?->notes ?? '',
                ])
                ->values()
                ->all();
        }

        return Inertia::render('Grades/Index', [
            'filters' => $filters,
            'sheet' => $sheet ? [
                'id' => $sheet->id,
                'status' => $sheet->status,
                'remarks' => $sheet->remarks,
            ] : null,
            'students' => $students,
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'grading_period_id' => ['required', 'exists:grading_periods,id'],
            'status' => ['required', Rule::in(['Draft', 'Submitted'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'students' => ['required', 'array', 'min:1'],
            'students.*.student_id' => ['required', 'exists:students,id'],
            'students.*.enrollment_header_id' => ['required', 'exists:enrollment_headers,id'],
            'students.*.grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'students.*.remarks' => ['required', Rule::in(['Passed', 'Failed', 'Incomplete', 'Dropped'])],
            'students.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $sheet = GradeSheet::query()->updateOrCreate(
                [
                    'term_id' => $validated['term_id'],
                    'section_id' => $validated['section_id'] ?? null,
                    'subject_id' => $validated['subject_id'],
                    'grading_period_id' => $validated['grading_period_id'],
                ],
                [
                    'status' => $validated['status'],
                    'remarks' => $validated['remarks'] ?? null,
                    'updated_by' => $request->user()->id,
                    'created_by' => $request->user()->id,
                ],
            );

            foreach ($validated['students'] as $student) {
                $sheet->grades()->updateOrCreate(
                    ['student_id' => $student['student_id']],
                    [
                        'enrollment_header_id' => $student['enrollment_header_id'],
                        'grade' => $student['grade'] ?? null,
                        'remarks' => $student['remarks'],
                        'notes' => $student['notes'] ?? null,
                    ],
                );
            }
        });

        return redirect()
            ->route('grades.index', [
                'term_id' => $validated['term_id'],
                'section_id' => $validated['section_id'] ?? '',
                'subject_id' => $validated['subject_id'],
                'grading_period_id' => $validated['grading_period_id'],
            ])
            ->with('success', 'Grades saved successfully.');
    }

    private function options(): array
    {
        return [
            'terms' => Term::query()
                ->with('schoolYear')
                ->orderByDesc('start_date')
                ->get()
                ->map(fn (Term $term) => [
                    'id' => $term->id,
                    'label' => ($term->schoolYear?->school_year ? $term->schoolYear->school_year.' - ' : '').$term->term_name,
                ])
                ->values(),
            'sections' => Section::query()
                ->where('status', 'Active')
                ->orderBy('section_code')
                ->get()
                ->map(fn (Section $section) => ['id' => $section->id, 'label' => $section->section_code.' - '.$section->section_name])
                ->values(),
            'subjects' => Subject::query()
                ->where('status', 'Active')
                ->orderBy('subject_code')
                ->get(['id', 'subject_code', 'subject_name'])
                ->map(fn (Subject $subject) => ['id' => $subject->id, 'label' => $subject->subject_code.' - '.$subject->subject_name])
                ->values(),
            'gradingPeriods' => GradingPeriod::query()
                ->where('status', 'Open')
                ->orderBy('period_code')
                ->get(['id', 'term_id', 'period_code', 'period_name', 'weight_percent'])
                ->map(fn (GradingPeriod $period) => [
                    'id' => $period->id,
                    'term_id' => $period->term_id,
                    'label' => $period->period_code.' - '.$period->period_name.' ('.$period->weight_percent.'%)',
                ])
                ->values(),
        ];
    }
}
