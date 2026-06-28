<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDetail;
use App\Models\BillingHeader;
use App\Models\EnrollmentHeader;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function student(Request $request): Response
    {
        $student = $request->user()
            ->studentProfile()
            ->with(['contacts', 'guardians', 'addresses'])
            ->first();

        return Inertia::render('Portal/Student', [
            'account' => [
                'name' => $request->user()->full_name ?: $request->user()->name,
                'email' => $request->user()->email,
                'username' => $request->user()->username,
                'role' => $request->user()->role,
                'status' => $request->user()->status,
            ],
            'student' => $student ? $this->studentPayload($student) : null,
            'cards' => [
                ['title' => 'Profile', 'description' => 'Student biodata, contact details, and guardian records.'],
                ['title' => 'Class Schedule', 'description' => 'Current term subjects and assigned sections.'],
                ['title' => 'Grades', 'description' => 'Posted grades by grading period and final rating.'],
                ['title' => 'Attendance', 'description' => 'Attendance marks and class session history.'],
                ['title' => 'Billing', 'description' => 'Assessment, balance, and payment history.'],
            ],
        ]);
    }

    public function parent(Request $request): Response
    {
        $students = $request->user()
            ->guardianLinks()
            ->with('student.contacts', 'student.guardians', 'student.addresses')
            ->get()
            ->pluck('student')
            ->filter()
            ->unique('id')
            ->values()
            ->map(fn (Student $student) => $this->studentPayload($student));

        return Inertia::render('Portal/Parent', [
            'account' => [
                'name' => $request->user()->full_name ?: $request->user()->name,
                'email' => $request->user()->email,
                'username' => $request->user()->username,
                'role' => $request->user()->role,
                'status' => $request->user()->status,
            ],
            'students' => $students,
            'cards' => [
                ['title' => 'Linked Students', 'description' => 'Authorized student records assigned to this guardian account.'],
                ['title' => 'Attendance Monitoring', 'description' => 'Class attendance summaries and recent absence indicators.'],
                ['title' => 'Grade Viewing', 'description' => 'Posted grades and academic standing per linked student.'],
                ['title' => 'Billing Balance', 'description' => 'Outstanding balances, assessment records, and payment history.'],
                ['title' => 'Announcements', 'description' => 'School advisories and portal notifications.'],
            ],
        ]);
    }

    private function studentPayload(Student $student): array
    {
        $enrollment = EnrollmentHeader::query()
            ->with(['term', 'program', 'section', 'subjects.subject'])
            ->where('student_id', $student->id)
            ->latest('enrollment_date')
            ->first();

        $billing = BillingHeader::query()
            ->where('student_id', $student->id)
            ->latest('billing_date')
            ->first();

        $attendance = AttendanceDetail::query()
            ->with('session.subject')
            ->where('student_id', $student->id)
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (AttendanceDetail $detail) => [
                'date' => optional($detail->session?->attendance_date)->format('M d, Y'),
                'subject' => $detail->session?->subject?->subject_code ?? '-',
                'status' => $detail->status,
                'remarks' => $detail->remarks,
            ]);

        $grades = Grade::query()
            ->with('sheet.subject', 'sheet.gradingPeriod')
            ->where('student_id', $student->id)
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (Grade $grade) => [
                'subject' => $grade->sheet?->subject?->subject_code ?? '-',
                'period' => $grade->sheet?->gradingPeriod?->period_name ?? '-',
                'grade' => $grade->grade,
                'remarks' => $grade->remarks,
            ]);

        return [
            'id' => $student->id,
            'student_no' => $student->student_no,
            'name' => $student->full_name,
            'status' => $student->status,
            'student_type' => $student->student_type,
            'birth_date' => optional($student->birth_date)->format('M d, Y'),
            'sex' => $student->sex,
            'contact' => optional($student->contacts->firstWhere('is_primary', true) ?? $student->contacts->first())->mobile_no
                ?: optional($student->contacts->firstWhere('is_primary', true) ?? $student->contacts->first())->email,
            'guardian' => optional($student->guardians->first())->full_name,
            'enrollment' => $enrollment ? [
                'enrollment_no' => $enrollment->enrollment_no,
                'term' => $enrollment->term?->term_name,
                'program' => $enrollment->program?->program_code,
                'section' => $enrollment->section?->section_name,
                'year_level' => $enrollment->year_level,
                'status' => $enrollment->status,
                'subjects' => $enrollment->subjects->map(fn ($subject) => [
                    'code' => $subject->subject?->subject_code,
                    'name' => $subject->subject?->subject_name,
                    'units' => $subject->units,
                    'status' => $subject->status,
                ])->values(),
            ] : null,
            'billing' => $billing ? [
                'billing_no' => $billing->billing_no,
                'total' => $this->money($billing->total_amount),
                'paid' => $this->money($billing->paid_amount),
                'balance' => $this->money($billing->balance_amount),
                'status' => $billing->status,
            ] : null,
            'attendance' => $attendance,
            'grades' => $grades,
        ];
    }

    private function money(mixed $amount): string
    {
        return '₱'.number_format((float) $amount, 2);
    }
}
