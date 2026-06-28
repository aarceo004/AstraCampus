<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\BillingHeader;
use App\Models\BillingItem;
use App\Models\ClassSchedule;
use App\Models\Department;
use App\Models\EnrollmentHeader;
use App\Models\EnrollmentSubject;
use App\Models\Faculty;
use App\Models\FeeType;
use App\Models\Grade;
use App\Models\GradeSheet;
use App\Models\GradingPeriod;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Room;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAddress;
use App\Models\StudentContact;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AstraCampusDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $users = $this->seedUsers();
            $setup = $this->seedAcademicSetup();
            $students = $this->seedStudents($users, $setup);

            $this->seedApplicants($users, $setup, $students);
            $this->seedSchedules($users, $setup);
            $enrollments = $this->seedEnrollments($users, $setup, $students);
            $this->seedBilling($users, $setup, $enrollments);
            $this->seedAttendance($users, $setup, $students, $enrollments);
            $this->seedGrades($users, $setup, $students, $enrollments);
            $this->seedSettings();
        });
    }

    private function seedUsers(): array
    {
        $password = Hash::make('password');

        $accounts = [
            'admin' => ['AstraCampus Admin', 'admin@astracampus.test', User::ROLE_ADMIN],
            'registrar' => ['Rina Registrar', 'registrar@astracampus.test', User::ROLE_REGISTRAR],
            'cashier' => ['Carlos Cashier', 'cashier@astracampus.test', User::ROLE_CASHIER],
            'faculty' => ['Faye Faculty', 'faculty@astracampus.test', User::ROLE_FACULTY],
            'student001' => ['Arwin Arceo', 'student001@astracampus.test', User::ROLE_STUDENT],
            'parent001' => ['Ana Arceo', 'parent001@astracampus.test', User::ROLE_PARENT],
        ];

        $users = [];

        foreach ($accounts as $username => [$name, $email, $role]) {
            $users[$username] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'username' => $username,
                    'full_name' => $name,
                    'role' => $role,
                    'status' => User::STATUS_ACTIVE,
                    'password' => $password,
                ],
            );
        }

        return $users;
    }

    private function seedAcademicSetup(): array
    {
        $department = Department::updateOrCreate(
            ['department_code' => 'CAS'],
            ['department_name' => 'College of Arts and Sciences', 'status' => 'Active'],
        );

        $program = Program::updateOrCreate(
            ['program_code' => 'BSIT'],
            [
                'department_id' => $department->id,
                'program_name' => 'Bachelor of Science in Information Technology',
                'level_type' => 'College',
                'status' => 'Active',
            ],
        );

        $schoolYear = SchoolYear::updateOrCreate(
            ['school_year' => '2026-2027'],
            [
                'start_date' => '2026-06-01',
                'end_date' => '2027-03-31',
                'status' => 'Open',
            ],
        );

        $firstTerm = Term::updateOrCreate(
            ['school_year_id' => $schoolYear->id, 'term_code' => '1ST'],
            [
                'term_name' => 'First Semester',
                'start_date' => '2026-06-01',
                'end_date' => '2026-10-31',
                'status' => 'Open',
            ],
        );

        $secondTerm = Term::updateOrCreate(
            ['school_year_id' => $schoolYear->id, 'term_code' => '2ND'],
            [
                'term_name' => 'Second Semester',
                'start_date' => '2026-11-01',
                'end_date' => '2027-03-31',
                'status' => 'Open',
            ],
        );

        $section = Section::updateOrCreate(
            ['section_code' => 'BSIT-1A'],
            [
                'program_id' => $program->id,
                'section_name' => 'BSIT 1A',
                'year_level' => 1,
                'capacity' => 40,
                'status' => 'Active',
            ],
        );

        $room = Room::updateOrCreate(
            ['room_code' => 'LAB-101'],
            ['room_name' => 'Computer Laboratory 101', 'room_type' => 'Laboratory', 'capacity' => 35, 'status' => 'Active'],
        );

        $room2 = Room::updateOrCreate(
            ['room_code' => 'RM-201'],
            ['room_name' => 'Lecture Room 201', 'room_type' => 'Lecture', 'capacity' => 45, 'status' => 'Active'],
        );

        $faculty = Faculty::updateOrCreate(
            ['employee_no' => 'FAC-2026-0001'],
            [
                'first_name' => 'Faye',
                'middle_name' => null,
                'last_name' => 'Faculty',
                'department_id' => $department->id,
                'email' => 'faculty@astracampus.test',
                'contact_no' => '09170001001',
                'user_id' => User::query()->where('email', 'faculty@astracampus.test')->value('id'),
                'status' => 'Active',
            ],
        );

        Faculty::updateOrCreate(
            ['employee_no' => 'FAC-2026-0002'],
            [
                'first_name' => 'Marco',
                'middle_name' => null,
                'last_name' => 'Santos',
                'department_id' => $department->id,
                'email' => 'marco.santos@example.test',
                'contact_no' => '09170001002',
                'user_id' => null,
                'status' => 'Active',
            ],
        );

        Faculty::updateOrCreate(
            ['employee_no' => 'FAC-2026-0003'],
            [
                'first_name' => 'Lina',
                'middle_name' => null,
                'last_name' => 'Reyes',
                'department_id' => $department->id,
                'email' => 'lina.reyes@example.test',
                'contact_no' => '09170001003',
                'user_id' => null,
                'status' => 'Inactive',
            ],
        );

        $subjects = collect([
            ['IT101', 'Introduction to Computing', 'Core IT fundamentals', 3],
            ['IT102', 'Computer Programming 1', 'Programming fundamentals', 3],
            ['GE101', 'Understanding the Self', 'General education subject', 3],
        ])->mapWithKeys(function (array $subject): array {
            return [
                $subject[0] => Subject::updateOrCreate(
                    ['subject_code' => $subject[0]],
                    [
                        'subject_name' => $subject[1],
                        'description' => $subject[2],
                        'units' => $subject[3],
                        'subject_type' => 'Lecture',
                        'status' => 'Active',
                    ],
                ),
            ];
        });

        $periods = collect([
            ['PRELIM', 'Prelim', 30],
            ['MIDTERM', 'Midterm', 30],
            ['FINAL', 'Final', 40],
        ])->mapWithKeys(function (array $period) use ($firstTerm): array {
            return [
                $period[0] => GradingPeriod::updateOrCreate(
                    ['term_id' => $firstTerm->id, 'period_code' => $period[0]],
                    ['period_name' => $period[1], 'weight_percent' => $period[2], 'status' => 'Open'],
                ),
            ];
        });

        $fees = collect([
            ['TUITION', 'Tuition Fee', 'Tuition'],
            ['MISC', 'Miscellaneous Fee', 'Miscellaneous'],
            ['LAB', 'Laboratory Fee', 'Laboratory'],
        ])->mapWithKeys(function (array $fee): array {
            return [
                $fee[0] => FeeType::updateOrCreate(
                    ['fee_code' => $fee[0]],
                    ['fee_name' => $fee[1], 'fee_category' => $fee[2], 'status' => 'Active'],
                ),
            ];
        });

        foreach ([['TUITION', 18000], ['MISC', 4500], ['LAB', 2500]] as [$feeCode, $amount]) {
            DB::table('fee_schedules')->updateOrInsert(
                ['term_id' => $firstTerm->id, 'program_id' => $program->id, 'year_level' => 1, 'fee_type_id' => $fees[$feeCode]->id],
                ['amount' => $amount, 'calculation_type' => 'Fixed', 'status' => 'Active', 'created_at' => now(), 'updated_at' => now()],
            );
        }

        return compact('department', 'program', 'schoolYear', 'firstTerm', 'secondTerm', 'section', 'room', 'room2', 'faculty', 'subjects', 'periods', 'fees');
    }

    private function seedSchedules(array $users, array $setup): void
    {
        foreach ([
            ['IT101', $setup['room']->id, 'Monday', '08:00', '09:30'],
            ['IT102', $setup['room']->id, 'Wednesday', '10:00', '11:30'],
            ['GE101', $setup['room2']->id, 'Friday', '13:00', '14:30'],
        ] as [$subjectCode, $roomId, $day, $start, $end]) {
            ClassSchedule::updateOrCreate(
                [
                    'term_id' => $setup['firstTerm']->id,
                    'section_id' => $setup['section']->id,
                    'subject_id' => $setup['subjects'][$subjectCode]->id,
                    'day_of_week' => $day,
                    'start_time' => $start,
                ],
                [
                    'faculty_id' => $setup['faculty']->id,
                    'room_id' => $roomId,
                    'end_time' => $end,
                    'status' => 'Active',
                    'remarks' => 'Demo class schedule',
                    'created_by' => $users['registrar']->id,
                    'updated_by' => $users['registrar']->id,
                ],
            );
        }
    }

    private function seedStudents(array $users, array $setup): array
    {
        $rows = [
            [
                'student_no' => '001',
                'first_name' => 'Arwin Onio',
                'middle_name' => null,
                'last_name' => 'Arceo',
                'birth_date' => '2008-04-12',
                'sex' => 'Male',
                'student_type' => 'New',
                'status' => 'Active',
                'mobile_no' => '09171232239',
                'email' => 'student001@astracampus.test',
                'portal_user_id' => $users['student001']->id,
                'guardian_user_id' => $users['parent001']->id,
                'guardian_name' => 'Ana Arceo',
                'guardian_contact' => '09181230001',
            ],
            [
                'student_no' => '0002',
                'first_name' => 'Flynn Arren Del Rosario',
                'middle_name' => null,
                'last_name' => 'Arceo',
                'birth_date' => '2008-09-24',
                'sex' => 'Male',
                'student_type' => 'Transferee',
                'status' => 'Active',
                'mobile_no' => '09171232239',
                'email' => 'flynn.arceo@example.test',
                'portal_user_id' => null,
                'guardian_user_id' => null,
                'guardian_name' => 'Mario Arceo',
                'guardian_contact' => '09181230002',
            ],
            [
                'student_no' => '0003',
                'first_name' => 'Mikaela',
                'middle_name' => 'Santos',
                'last_name' => 'Reyes',
                'birth_date' => '2009-01-15',
                'sex' => 'Female',
                'student_type' => 'New',
                'status' => 'Inactive',
                'mobile_no' => '09170000003',
                'email' => 'mikaela.reyes@example.test',
                'portal_user_id' => null,
                'guardian_user_id' => null,
                'guardian_name' => 'Lorna Reyes',
                'guardian_contact' => '09181230003',
            ],
        ];

        $students = [];

        foreach ($rows as $row) {
            $student = $row['portal_user_id']
                ? Student::query()->where('portal_user_id', $row['portal_user_id'])->first()
                : null;

            $student ??= Student::query()->where('student_no', $row['student_no'])->first();

            $studentData = [
                'student_no' => $row['student_no'],
                'first_name' => $row['first_name'],
                'middle_name' => $row['middle_name'],
                'last_name' => $row['last_name'],
                'birth_date' => $row['birth_date'],
                'sex' => $row['sex'],
                'civil_status' => 'Single',
                'nationality' => 'Filipino',
                'religion' => 'Roman Catholic',
                'student_type' => $row['student_type'],
                'status' => $row['status'],
                'portal_user_id' => $row['portal_user_id'],
                'updated_by' => $users['admin']->id,
            ];

            if ($student) {
                $student->update($studentData);
            } else {
                $student = Student::create($studentData + ['created_by' => $users['admin']->id]);
            }

            StudentAddress::updateOrCreate(
                ['student_id' => $student->id, 'address_type' => 'Home'],
                ['address_line' => 'Demo Address', 'barangay' => 'Poblacion', 'city' => 'Quezon City', 'province' => 'Metro Manila', 'zip_code' => '1100'],
            );

            StudentContact::updateOrCreate(
                ['student_id' => $student->id, 'is_primary' => true],
                ['mobile_no' => $row['mobile_no'], 'email' => $row['email'], 'telephone_no' => null],
            );

            Guardian::updateOrCreate(
                ['student_id' => $student->id, 'guardian_type' => 'Primary'],
                [
                    'full_name' => $row['guardian_name'],
                    'relationship' => 'Parent',
                    'contact_no' => $row['guardian_contact'],
                    'email' => $row['guardian_user_id'] ? 'parent001@astracampus.test' : null,
                    'address' => 'Demo Address',
                    'occupation' => 'Guardian',
                    'is_portal_allowed' => (bool) $row['guardian_user_id'],
                    'portal_user_id' => $row['guardian_user_id'],
                ],
            );

            $students[$row['student_no']] = $student;
        }

        return $students;
    }

    private function seedApplicants(array $users, array $setup, array $students): void
    {
        $rows = [
            ['APP-2026-0001', 'Lance', 'Garcia', 'Pending', null],
            ['APP-2026-0002', 'Bianca', 'Cruz', 'For Review', null],
            ['APP-2026-0003', 'Arwin Onio', 'Arceo', 'Accepted', $students['001']->id],
        ];

        foreach ($rows as [$applicationNo, $firstName, $lastName, $status, $convertedStudentId]) {
            Applicant::updateOrCreate(
                ['application_no' => $applicationNo],
                [
                    'first_name' => $firstName,
                    'middle_name' => null,
                    'last_name' => $lastName,
                    'birth_date' => '2008-05-10',
                    'sex' => 'Male',
                    'program_id' => $setup['program']->id,
                    'previous_school' => 'Demo High School',
                    'contact_no' => '09170000000',
                    'email' => strtolower(str_replace(' ', '.', $firstName)).'.'.strtolower($lastName).'@example.test',
                    'address_line' => 'Demo Address',
                    'guardian_name' => 'Demo Guardian',
                    'guardian_contact_no' => '09181112222',
                    'application_date' => '2026-06-15',
                    'status' => $status,
                    'remarks' => 'Demo applicant record',
                    'converted_student_id' => $convertedStudentId,
                    'created_by' => $users['registrar']->id,
                ],
            );
        }
    }

    private function seedEnrollments(array $users, array $setup, array $students): array
    {
        $enrollments = [];

        foreach ([['001', 'ENR-2026-0001', 'Enrolled'], ['0002', 'ENR-2026-0002', 'Enrolled']] as [$studentNo, $enrollmentNo, $status]) {
            $enrollment = EnrollmentHeader::updateOrCreate(
                ['enrollment_no' => $enrollmentNo],
                [
                    'student_id' => $students[$studentNo]->id,
                    'term_id' => $setup['firstTerm']->id,
                    'program_id' => $setup['program']->id,
                    'section_id' => $setup['section']->id,
                    'enrollment_date' => '2026-06-20',
                    'year_level' => '1',
                    'total_units' => $setup['subjects']->sum('units'),
                    'status' => $status,
                    'remarks' => 'Demo enrollment',
                    'created_by' => $users['registrar']->id,
                    'updated_by' => $users['registrar']->id,
                ],
            );

            foreach ($setup['subjects'] as $subject) {
                EnrollmentSubject::updateOrCreate(
                    ['enrollment_header_id' => $enrollment->id, 'subject_id' => $subject->id],
                    ['units' => $subject->units, 'status' => 'Enrolled'],
                );
            }

            $enrollments[$studentNo] = $enrollment;
        }

        return $enrollments;
    }

    private function seedBilling(array $users, array $setup, array $enrollments): void
    {
        $billingRows = [
            ['001', 'BIL-2026-0001', 25000, 10000, 'Partial'],
            ['0002', 'BIL-2026-0002', 25000, 25000, 'Paid'],
        ];

        foreach ($billingRows as [$studentNo, $billingNo, $total, $paid, $status]) {
            $enrollment = $enrollments[$studentNo];
            $billing = BillingHeader::updateOrCreate(
                ['billing_no' => $billingNo],
                [
                    'enrollment_header_id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'billing_date' => '2026-06-21',
                    'total_amount' => $total,
                    'paid_amount' => $paid,
                    'balance_amount' => $total - $paid,
                    'status' => $status,
                    'remarks' => 'Demo billing',
                    'created_by' => $users['cashier']->id,
                    'updated_by' => $users['cashier']->id,
                ],
            );

            foreach ([['TUITION', 18000], ['MISC', 4500], ['LAB', 2500]] as [$feeCode, $amount]) {
                BillingItem::updateOrCreate(
                    ['billing_header_id' => $billing->id, 'fee_type_id' => $setup['fees'][$feeCode]->id],
                    ['description' => $setup['fees'][$feeCode]->fee_name, 'amount' => $amount],
                );
            }

            if ($paid > 0) {
                Payment::updateOrCreate(
                    ['payment_no' => str_replace('BIL', 'PAY', $billingNo)],
                    [
                        'billing_header_id' => $billing->id,
                        'payment_date' => '2026-06-22',
                        'amount' => $paid,
                        'payment_method' => 'Cash',
                        'reference_no' => null,
                        'status' => 'Posted',
                        'remarks' => 'Demo payment',
                        'received_by' => $users['cashier']->id,
                    ],
                );
            }
        }
    }

    private function seedAttendance(array $users, array $setup, array $students, array $enrollments): void
    {
        $session = AttendanceSession::updateOrCreate(
            [
                'term_id' => $setup['firstTerm']->id,
                'section_id' => $setup['section']->id,
                'subject_id' => $setup['subjects']['IT101']->id,
                'attendance_date' => '2026-06-24',
            ],
            [
                'session_label' => 'Morning Class',
                'status' => 'Posted',
                'remarks' => 'Demo attendance',
                'created_by' => $users['faculty']->id,
                'updated_by' => $users['faculty']->id,
            ],
        );

        foreach ([['001', 'Present'], ['0002', 'Late']] as [$studentNo, $status]) {
            AttendanceDetail::updateOrCreate(
                ['attendance_session_id' => $session->id, 'student_id' => $students[$studentNo]->id],
                [
                    'enrollment_header_id' => $enrollments[$studentNo]->id,
                    'status' => $status,
                    'time_in' => $status === 'Late' ? '08:20:00' : '08:00:00',
                    'time_out' => '10:00:00',
                    'remarks' => $status === 'Late' ? 'Arrived after grace period' : null,
                ],
            );
        }
    }

    private function seedGrades(array $users, array $setup, array $students, array $enrollments): void
    {
        $sheet = GradeSheet::updateOrCreate(
            [
                'term_id' => $setup['firstTerm']->id,
                'section_id' => $setup['section']->id,
                'subject_id' => $setup['subjects']['IT101']->id,
                'grading_period_id' => $setup['periods']['PRELIM']->id,
            ],
            [
                'status' => 'Submitted',
                'remarks' => 'Demo grade sheet',
                'created_by' => $users['faculty']->id,
                'updated_by' => $users['faculty']->id,
            ],
        );

        foreach ([['001', 92.50, 'Passed'], ['0002', 88.00, 'Passed']] as [$studentNo, $grade, $remarks]) {
            Grade::updateOrCreate(
                ['grade_sheet_id' => $sheet->id, 'student_id' => $students[$studentNo]->id],
                [
                    'enrollment_header_id' => $enrollments[$studentNo]->id,
                    'grade' => $grade,
                    'remarks' => $remarks,
                    'notes' => 'Demo grade',
                ],
            );
        }
    }

    private function seedSettings(): void
    {
        foreach ([
            'school_name' => 'AstraCampus',
            'school_tagline' => 'Integrated Student Information System',
            'school_address' => 'Demo Campus, Metro Manila',
            'school_contact' => '0917-000-0000',
            'school_email' => 'admin@astracampus.test',
        ] as $key => $value) {
            DB::table('app_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }
}
