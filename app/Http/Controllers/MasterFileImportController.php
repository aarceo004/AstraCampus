<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\ImportBatch;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAddress;
use App\Models\StudentContact;
use App\Models\Subject;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterFileImportController extends Controller
{
    private const SESSION_KEY = 'master_file_import_preview';

    public function index(Request $request, SettingsService $settingsService): Response
    {
        $preview = $request->session()->get(self::SESSION_KEY);

        $batches = ImportBatch::query()
            ->with('creator:id,name')
            ->latest()
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString();

        return Inertia::render('Imports/Index', [
            'profiles' => $this->profiles(),
            'selectedProfile' => $preview['profile'] ?? 'students',
            'preview' => $preview,
            'batches' => $batches,
        ]);
    }

    public function sample(string $profile): StreamedResponse
    {
        $profileConfig = $this->profile($profile);
        abort_unless($profileConfig, 404);

        return response()->streamDownload(function () use ($profileConfig) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $profileConfig['headers']);

            foreach ($profileConfig['sample_rows'] as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $profileConfig['sample_filename'], [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function preview(Request $request, SettingsService $settingsService): Response|RedirectResponse
    {
        $data = $request->validate([
            'profile' => ['required', 'string'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);
        $profile = $this->profile($data['profile']);

        if (! $profile) {
            return back()->withErrors(['profile' => 'Select a valid import profile.']);
        }

        $preview = $this->buildPreview($profile, $data['profile'], $request);
        $request->session()->put(self::SESSION_KEY, $preview);

        ImportBatch::create([
            'profile' => $data['profile'],
            'filename' => $preview['filename'],
            'total_rows' => $preview['summary']['total'],
            'valid_rows' => $preview['summary']['valid'],
            'invalid_rows' => $preview['summary']['invalid'],
            'status' => $preview['summary']['invalid'] > 0 ? 'Has Errors' : 'Previewed',
            'summary' => $preview['summary'],
            'created_by' => $request->user()->id,
        ]);

        return Inertia::render('Imports/Index', [
            'profiles' => $this->profiles(),
            'selectedProfile' => $data['profile'],
            'preview' => $preview,
            'batches' => ImportBatch::query()->with('creator:id,name')->latest()->paginate($settingsService->rowsPerPage()),
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'profile' => ['required', 'string'],
            'token' => ['required', 'string'],
        ]);
        $preview = $request->session()->get(self::SESSION_KEY);

        if (! $preview || $preview['profile'] !== $data['profile'] || $preview['token'] !== $data['token']) {
            return back()->withErrors(['import' => 'Preview the file again before applying the import.']);
        }

        if ($preview['summary']['invalid'] > 0) {
            return back()->withErrors(['import' => 'Fix all row errors before applying the import.']);
        }

        DB::transaction(function () use ($preview, $request) {
            foreach ($preview['rows'] as $row) {
                $this->applyRow($preview['profile'], $row['data'], $request->user()->id);
            }

            ImportBatch::create([
                'profile' => $preview['profile'],
                'filename' => $preview['filename'],
                'total_rows' => $preview['summary']['total'],
                'valid_rows' => $preview['summary']['valid'],
                'invalid_rows' => $preview['summary']['invalid'],
                'status' => 'Imported',
                'summary' => $preview['summary'],
                'created_by' => $request->user()->id,
            ]);
        });

        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('imports.index')
            ->with('success', "{$preview['summary']['valid']} row(s) imported successfully.");
    }

    private function buildPreview(array $profile, string $profileKey, Request $request): array
    {
        [$headers, $records] = $this->readCsv($request->file('file')->getRealPath());
        $missingHeaders = array_values(array_diff($profile['headers'], $headers));
        $rows = [];
        $seenKeys = [];

        if ($missingHeaders !== []) {
            return [
                'profile' => $profileKey,
                'token' => Str::uuid()->toString(),
                'filename' => $request->file('file')->getClientOriginalName(),
                'headers' => $headers,
                'missing_headers' => $missingHeaders,
                'rows' => [],
                'summary' => [
                    'total' => 0,
                    'valid' => 0,
                    'invalid' => count($missingHeaders),
                ],
            ];
        }

        foreach ($records as $record) {
            $errors = $this->validateRow($profileKey, $record['data'], $seenKeys);
            $rows[] = [
                'row_number' => $record['row_number'],
                'data' => $record['data'],
                'errors' => $errors,
                'status' => $errors === [] ? 'Valid' : 'Error',
            ];
        }

        $invalid = collect($rows)->filter(fn ($row) => $row['errors'] !== [])->count();

        return [
            'profile' => $profileKey,
            'token' => Str::uuid()->toString(),
            'filename' => $request->file('file')->getClientOriginalName(),
            'headers' => $headers,
            'missing_headers' => [],
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
                'valid' => count($rows) - $invalid,
                'invalid' => $invalid,
            ],
        ];
    }

    private function readCsv(string $path): array
    {
        $file = new \SplFileObject($path);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);
        $rawHeaders = [];
        $records = [];

        foreach ($file as $index => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($rawHeaders === []) {
                $rawHeaders = array_map(fn ($header) => $this->normalizeHeader((string) $header), $row);
                continue;
            }

            $data = [];
            foreach ($rawHeaders as $headerIndex => $header) {
                if ($header === '') {
                    continue;
                }

                $data[$header] = trim((string) ($row[$headerIndex] ?? ''));
            }

            if (collect($data)->every(fn ($value) => $value === '')) {
                continue;
            }

            $records[] = [
                'row_number' => $index + 1,
                'data' => $data,
            ];
        }

        return [$rawHeaders, $records];
    }

    private function normalizeHeader(string $header): string
    {
        return Str::of($header)
            ->replace("\u{FEFF}", '')
            ->trim()
            ->lower()
            ->replace(' ', '_')
            ->toString();
    }

    private function validateRow(string $profile, array $data, array &$seenKeys): array
    {
        $errors = [];

        return match ($profile) {
            'students' => $this->validateStudentRow($data, $seenKeys, $errors),
            'subjects' => $this->validateSubjectRow($data, $seenKeys, $errors),
            'sections' => $this->validateSectionRow($data, $seenKeys, $errors),
            'faculty' => $this->validateFacultyRow($data, $seenKeys, $errors),
            default => ['Invalid import profile.'],
        };
    }

    private function validateStudentRow(array $data, array &$seenKeys, array $errors): array
    {
        $studentNo = strtoupper($data['student_no'] ?? '');

        if ($studentNo === '') {
            $errors[] = 'student_no is required.';
        } elseif (isset($seenKeys[$studentNo])) {
            $errors[] = 'Duplicate student_no in file.';
        } elseif (Student::where('student_no', $studentNo)->exists()) {
            $errors[] = 'student_no already exists.';
        }

        $seenKeys[$studentNo] = true;

        foreach (['first_name', 'last_name', 'birth_date', 'sex'] as $field) {
            if (($data[$field] ?? '') === '') {
                $errors[] = "{$field} is required.";
            }
        }

        if (($data['birth_date'] ?? '') !== '' && ! strtotime($data['birth_date'])) {
            $errors[] = 'birth_date must be a valid date.';
        }

        if (! in_array($this->normalizeSex($data['sex'] ?? ''), ['Male', 'Female'], true)) {
            $errors[] = 'sex must be Male or Female.';
        }

        if (! $this->normalizeStudentType($data['student_type'] ?? '')) {
            $errors[] = 'student_type must be New, Transferee, Continuing, or Returnee.';
        }

        if (! $this->normalizeStudentStatus($data['status'] ?? '')) {
            $errors[] = 'status must be Active, Inactive, Dropped, Transferred, or Graduated.';
        }

        return $errors;
    }

    private function validateSubjectRow(array $data, array &$seenKeys, array $errors): array
    {
        $code = strtoupper($data['subject_code'] ?? '');

        if ($code === '') {
            $errors[] = 'subject_code is required.';
        } elseif (isset($seenKeys[$code])) {
            $errors[] = 'Duplicate subject_code in file.';
        } elseif (Subject::where('subject_code', $code)->exists()) {
            $errors[] = 'subject_code already exists.';
        }

        $seenKeys[$code] = true;

        if (($data['subject_name'] ?? '') === '') {
            $errors[] = 'subject_name is required.';
        }

        if (! is_numeric($data['units'] ?? null) || (float) $data['units'] < 0) {
            $errors[] = 'units must be zero or greater.';
        }

        if (! $this->normalizeStatus($data['status'] ?? '')) {
            $errors[] = 'status must be Active or Inactive.';
        }

        return $errors;
    }

    private function validateSectionRow(array $data, array &$seenKeys, array $errors): array
    {
        $code = strtoupper($data['section_code'] ?? '');

        if ($code === '') {
            $errors[] = 'section_code is required.';
        } elseif (isset($seenKeys[$code])) {
            $errors[] = 'Duplicate section_code in file.';
        } elseif (Section::where('section_code', $code)->exists()) {
            $errors[] = 'section_code already exists.';
        }

        $seenKeys[$code] = true;

        if (($data['section_name'] ?? '') === '') {
            $errors[] = 'section_name is required.';
        }

        if (! Program::where('program_code', $data['program_code'] ?? '')->exists()) {
            $errors[] = 'program_code does not exist.';
        }

        if (($data['capacity'] ?? '') !== '' && (! is_numeric($data['capacity']) || (int) $data['capacity'] < 0)) {
            $errors[] = 'capacity must be zero or greater.';
        }

        if (! $this->normalizeStatus($data['status'] ?? '')) {
            $errors[] = 'status must be Active or Inactive.';
        }

        return $errors;
    }

    private function validateFacultyRow(array $data, array &$seenKeys, array $errors): array
    {
        $employeeNo = strtoupper($data['employee_no'] ?? '');

        if ($employeeNo === '') {
            $errors[] = 'employee_no is required.';
        } elseif (isset($seenKeys[$employeeNo])) {
            $errors[] = 'Duplicate employee_no in file.';
        } elseif (Faculty::where('employee_no', $employeeNo)->exists()) {
            $errors[] = 'employee_no already exists.';
        }

        $seenKeys[$employeeNo] = true;

        foreach (['first_name', 'last_name'] as $field) {
            if (($data[$field] ?? '') === '') {
                $errors[] = "{$field} is required.";
            }
        }

        if (($data['department_code'] ?? '') !== '' && ! Department::where('department_code', strtoupper($data['department_code']))->exists()) {
            $errors[] = 'department_code does not exist.';
        }

        if (($data['email'] ?? '') !== '' && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'email must be a valid email address.';
        }

        if (! $this->normalizeStatus($data['status'] ?? '')) {
            $errors[] = 'status must be Active or Inactive.';
        }

        return $errors;
    }

    private function applyRow(string $profile, array $data, int $userId): void
    {
        match ($profile) {
            'students' => $this->applyStudent($data, $userId),
            'subjects' => $this->applySubject($data),
            'sections' => $this->applySection($data),
            'faculty' => $this->applyFaculty($data),
            default => null,
        };
    }

    private function applyStudent(array $data, int $userId): void
    {
        $student = Student::create([
            'student_no' => strtoupper($data['student_no']),
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?: null,
            'last_name' => $data['last_name'],
            'suffix' => $data['suffix'] ?: null,
            'birth_date' => $data['birth_date'],
            'sex' => $this->normalizeSex($data['sex']),
            'civil_status' => $data['civil_status'] ?: null,
            'nationality' => $data['nationality'] ?: null,
            'religion' => $data['religion'] ?: null,
            'student_type' => $this->normalizeStudentType($data['student_type'] ?? ''),
            'status' => $this->normalizeStudentStatus($data['status'] ?? ''),
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        if (($data['mobile_no'] ?? '') !== '' || ($data['email'] ?? '') !== '') {
            StudentContact::create([
                'student_id' => $student->id,
                'mobile_no' => $data['mobile_no'] ?: null,
                'email' => $data['email'] ?: null,
                'is_primary' => true,
            ]);
        }

        if (($data['address_line'] ?? '') !== '') {
            StudentAddress::create([
                'student_id' => $student->id,
                'address_type' => 'Home',
                'address_line' => $data['address_line'],
                'city' => $data['city'] ?: null,
                'province' => $data['province'] ?: null,
            ]);
        }

        if (($data['guardian_name'] ?? '') !== '') {
            Guardian::create([
                'student_id' => $student->id,
                'guardian_type' => $data['guardian_type'] ?: 'Guardian',
                'full_name' => $data['guardian_name'],
                'relationship' => $data['guardian_relationship'] ?: null,
                'contact_no' => $data['guardian_contact_no'] ?: null,
                'email' => $data['guardian_email'] ?: null,
                'is_portal_allowed' => false,
            ]);
        }
    }

    private function applySubject(array $data): void
    {
        Subject::create([
            'subject_code' => strtoupper($data['subject_code']),
            'subject_name' => $data['subject_name'],
            'description' => $data['description'] ?: null,
            'units' => $data['units'],
            'subject_type' => $data['subject_type'] ?: 'Lecture',
            'status' => $this->normalizeStatus($data['status'] ?? ''),
        ]);
    }

    private function applySection(array $data): void
    {
        $program = Program::where('program_code', $data['program_code'])->firstOrFail();

        Section::create([
            'program_id' => $program->id,
            'section_code' => strtoupper($data['section_code']),
            'section_name' => $data['section_name'],
            'year_level' => $data['year_level'] ?: null,
            'capacity' => $data['capacity'] === '' ? 0 : (int) $data['capacity'],
            'status' => $this->normalizeStatus($data['status'] ?? ''),
        ]);
    }

    private function applyFaculty(array $data): void
    {
        $department = ($data['department_code'] ?? '') !== ''
            ? Department::where('department_code', strtoupper($data['department_code']))->first()
            : null;

        Faculty::create([
            'employee_no' => strtoupper($data['employee_no']),
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?: null,
            'last_name' => $data['last_name'],
            'department_id' => $department?->id,
            'email' => $data['email'] ?: null,
            'contact_no' => $data['contact_no'] ?: null,
            'status' => $this->normalizeStatus($data['status'] ?? ''),
        ]);
    }

    private function normalizeStatus(string $status): ?string
    {
        $value = strtolower(trim($status));

        if ($value === '') {
            return 'Active';
        }

        return match ($value) {
            'active' => 'Active',
            'inactive' => 'Inactive',
            default => null,
        };
    }

    private function normalizeStudentStatus(string $status): ?string
    {
        $value = strtolower(trim($status));

        if ($value === '') {
            return 'Active';
        }

        return match ($value) {
            'active' => 'Active',
            'inactive' => 'Inactive',
            'dropped' => 'Dropped',
            'transferred' => 'Transferred',
            'graduated' => 'Graduated',
            default => null,
        };
    }

    private function normalizeStudentType(string $type): ?string
    {
        $value = strtolower(trim($type));

        if ($value === '') {
            return 'New';
        }

        return match ($value) {
            'new' => 'New',
            'transferee' => 'Transferee',
            'continuing' => 'Continuing',
            'returnee' => 'Returnee',
            default => null,
        };
    }

    private function normalizeSex(string $sex): ?string
    {
        $value = strtolower(trim($sex));

        return match ($value) {
            'm', 'male' => 'Male',
            'f', 'female' => 'Female',
            default => null,
        };
    }

    private function profile(string $profile): ?array
    {
        return collect($this->profiles())->firstWhere('key', $profile);
    }

    private function profiles(): array
    {
        return [
            [
                'key' => 'students',
                'label' => 'Students',
                'description' => 'Create student master records with primary contact, address, and guardian details.',
                'headers' => ['student_no', 'first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'sex', 'civil_status', 'nationality', 'religion', 'student_type', 'status', 'mobile_no', 'email', 'address_line', 'city', 'province', 'guardian_name', 'guardian_type', 'guardian_relationship', 'guardian_contact_no', 'guardian_email'],
                'sample_filename' => 'astracampus_student_import_sample.csv',
                'sample_rows' => [
                    ['2026-0001', 'Juan', 'Santos', 'Dela Cruz', '', '2008-06-15', 'Male', 'Single', 'Filipino', 'Catholic', 'New', 'Active', '09171234567', 'juan@example.com', '123 Mabini St.', 'Manila', 'Metro Manila', 'Maria Dela Cruz', 'Mother', 'Mother', '09181234567', 'maria@example.com'],
                    ['2026-0002', 'Ana', '', 'Reyes', '', '2009-02-20', 'Female', 'Single', 'Filipino', '', 'Transferee', 'Active', '09175551234', 'ana@example.com', '456 Rizal Ave.', 'Quezon City', 'Metro Manila', 'Pedro Reyes', 'Father', 'Father', '09185551234', 'pedro@example.com'],
                ],
            ],
            [
                'key' => 'subjects',
                'label' => 'Subjects',
                'description' => 'Create subject master records used by enrollment, attendance, and grades.',
                'headers' => ['subject_code', 'subject_name', 'description', 'units', 'subject_type', 'status'],
                'sample_filename' => 'astracampus_subject_import_sample.csv',
                'sample_rows' => [
                    ['MATH101', 'College Algebra', 'Fundamentals of algebra', '3.00', 'Lecture', 'Active'],
                    ['ENG101', 'Communication Skills', 'Reading, writing, and speaking fundamentals', '3.00', 'Lecture', 'Active'],
                ],
            ],
            [
                'key' => 'sections',
                'label' => 'Sections',
                'description' => 'Create sections by program code for enrollment assignment.',
                'headers' => ['section_code', 'section_name', 'program_code', 'year_level', 'capacity', 'status'],
                'sample_filename' => 'astracampus_section_import_sample.csv',
                'sample_rows' => [
                    ['BSIT-1A', 'BSIT 1A', 'BSIT', '1st Year', '40', 'Active'],
                    ['BSBA-1A', 'BSBA 1A', 'BSBA', '1st Year', '40', 'Active'],
                ],
            ],
            [
                'key' => 'faculty',
                'label' => 'Faculty',
                'description' => 'Create faculty master records for scheduling, attendance, and grading assignments.',
                'headers' => ['employee_no', 'first_name', 'middle_name', 'last_name', 'department_code', 'email', 'contact_no', 'status'],
                'sample_filename' => 'astracampus_faculty_import_sample.csv',
                'sample_rows' => [
                    ['FAC-2026-0101', 'Carlo', '', 'Mendoza', 'CAS', 'carlo.mendoza@example.com', '09170001101', 'Active'],
                    ['FAC-2026-0102', 'Elaine', 'Santos', 'Cruz', 'CAS', 'elaine.cruz@example.com', '09170001102', 'Active'],
                ],
            ],
        ];
    }
}
