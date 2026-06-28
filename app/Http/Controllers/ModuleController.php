<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModuleController extends Controller
{
    private const MODULES = [
        'students' => ['Student Management', 'Maintain student profiles, guardians, contacts, documents, and student status.', ['Admin', 'Registrar']],
        'admissions' => ['Admissions', 'Register applicants, track requirements, and approve qualified applicants for conversion.', ['Admin', 'Registrar']],
        'enrollment' => ['Enrollment', 'Create term enrollment, validate class load, and produce the billing assessment.', ['Admin', 'Registrar']],
        'faculty' => ['Faculty Management', 'Maintain instructor profiles, linked user accounts, department assignment, and active teaching load.', ['Admin', 'Registrar']],
        'academic-setup' => ['Academic Setup', 'Maintain school years, terms, programs, subjects, sections, rooms, and faculty.', ['Admin', 'Registrar']],
        'imports' => ['Data Import', 'Download templates, validate CSV files, and import approved master data with audit history.', ['Admin', 'Registrar']],
        'billing' => ['Billing & Payments', 'Review assessments, post payments, print receipts, and keep void audit history.', ['Admin', 'Cashier']],
        'attendance' => ['Attendance', 'Encode daily attendance for assigned class offerings.', ['Admin', 'Registrar', 'Faculty']],
        'grades' => ['Grades', 'Encode, submit, review, and reopen grades by grading period.', ['Admin', 'Registrar', 'Faculty']],
        'reports' => ['Reports', 'Generate academic, enrollment, attendance, billing, and operational reports.', ['Admin', 'Registrar', 'Cashier', 'Faculty']],
        'student-portal' => ['Student Portal', 'View personal profile, schedule, grades, attendance, billing, and announcements.', ['Student']],
        'parent-portal' => ['Parent / Guardian Portal', 'View authorized linked-student records and announcements.', ['Parent']],
    ];

    public function show(Request $request, string $module): Response
    {
        abort_unless(array_key_exists($module, self::MODULES), 404);

        [$title, $description, $roles] = self::MODULES[$module];
        abort_unless(in_array($request->user()->role, $roles, true), 403);

        return Inertia::render('Modules/Placeholder', [
            'module' => $module,
            'title' => $title,
            'description' => $description,
            'role' => $request->user()->role,
        ]);
    }
}
