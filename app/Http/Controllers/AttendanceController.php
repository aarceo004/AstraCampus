<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSession;
use App\Models\EnrollmentHeader;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'attendance_date' => $request->query('attendance_date', now()->format('Y-m-d')),
            'term_id' => $request->query('term_id', ''),
            'section_id' => $request->query('section_id', ''),
            'subject_id' => $request->query('subject_id', ''),
        ];

        $session = null;
        $students = [];

        if ($filters['term_id'] && $filters['subject_id']) {
            $session = AttendanceSession::query()
                ->with('details')
                ->where('attendance_date', $filters['attendance_date'])
                ->where('term_id', $filters['term_id'])
                ->where('subject_id', $filters['subject_id'])
                ->where(function ($query) use ($filters) {
                    $filters['section_id']
                        ? $query->where('section_id', $filters['section_id'])
                        : $query->whereNull('section_id');
                })
                ->first();

            $details = $session?->details?->keyBy('student_id') ?? collect();

            $students = EnrollmentHeader::query()
                ->with(['student.contacts'])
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
                    'status' => $details->get($enrollment->student_id)?->status ?? 'Present',
                    'time_in' => $details->get($enrollment->student_id)?->time_in,
                    'time_out' => $details->get($enrollment->student_id)?->time_out,
                    'remarks' => $details->get($enrollment->student_id)?->remarks ?? '',
                ])
                ->values()
                ->all();
        }

        return Inertia::render('Attendance/Index', [
            'filters' => $filters,
            'session' => $session ? [
                'id' => $session->id,
                'session_label' => $session->session_label,
                'status' => $session->status,
                'remarks' => $session->remarks,
            ] : null,
            'students' => $students,
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'term_id' => ['required', 'exists:terms,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'session_label' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'students' => ['required', 'array', 'min:1'],
            'students.*.student_id' => ['required', 'exists:students,id'],
            'students.*.enrollment_header_id' => ['required', 'exists:enrollment_headers,id'],
            'students.*.status' => ['required', Rule::in(['Present', 'Absent', 'Late', 'Excused'])],
            'students.*.time_in' => ['nullable', 'date_format:H:i'],
            'students.*.time_out' => ['nullable', 'date_format:H:i'],
            'students.*.remarks' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $session = AttendanceSession::query()->updateOrCreate(
                [
                    'attendance_date' => $validated['attendance_date'],
                    'term_id' => $validated['term_id'],
                    'section_id' => $validated['section_id'] ?? null,
                    'subject_id' => $validated['subject_id'],
                ],
                [
                    'session_label' => $validated['session_label'] ?? null,
                    'remarks' => $validated['remarks'] ?? null,
                    'status' => 'Posted',
                    'updated_by' => $request->user()->id,
                    'created_by' => $request->user()->id,
                ],
            );

            foreach ($validated['students'] as $student) {
                $session->details()->updateOrCreate(
                    ['student_id' => $student['student_id']],
                    [
                        'enrollment_header_id' => $student['enrollment_header_id'],
                        'status' => $student['status'],
                        'time_in' => $student['time_in'] ?? null,
                        'time_out' => $student['time_out'] ?? null,
                        'remarks' => $student['remarks'] ?? null,
                    ],
                );
            }
        });

        return redirect()
            ->route('attendance.index', [
                'attendance_date' => $validated['attendance_date'],
                'term_id' => $validated['term_id'],
                'section_id' => $validated['section_id'] ?? '',
                'subject_id' => $validated['subject_id'],
            ])
            ->with('success', 'Attendance saved successfully.');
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
                ->with('program')
                ->where('status', 'Active')
                ->orderBy('section_code')
                ->get()
                ->map(fn (Section $section) => [
                    'id' => $section->id,
                    'label' => $section->section_code.' - '.$section->section_name,
                    'program' => $section->program?->program_code,
                ])
                ->values(),
            'subjects' => Subject::query()
                ->where('status', 'Active')
                ->orderBy('subject_code')
                ->get(['id', 'subject_code', 'subject_name'])
                ->map(fn (Subject $subject) => [
                    'id' => $subject->id,
                    'label' => $subject->subject_code.' - '.$subject->subject_name,
                ])
                ->values(),
        ];
    }
}
