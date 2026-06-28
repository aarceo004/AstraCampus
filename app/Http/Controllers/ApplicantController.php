<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Program;
use App\Models\Student;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ApplicantController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $applicants = Applicant::query()
            ->with(['program', 'convertedStudent', 'documents'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query
                    ->where('application_no', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString()
            ->through(fn (Applicant $applicant) => $this->payload($applicant));

        return Inertia::render('Admissions/Index', [
            'applicants' => $applicants,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function create(SettingsService $settings): Response
    {
        return Inertia::render('Admissions/Form', [
            'applicant' => null,
            'programs' => $this->programOptions(),
            'nextApplicationNo' => $this->nextNumber($settings->get('prefix_application'), 'applicants', 'application_no'),
        ]);
    }

    public function store(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $this->validateApplicant($request, $settings);

        $applicant = DB::transaction(function () use ($data, $request) {
            $applicant = Applicant::create($data['applicant'] + [
                'created_by' => $request->user()->id,
            ]);

            $this->storeDocuments($applicant, $request);

            return $applicant;
        });

        return redirect()
            ->route('admissions.edit', $applicant)
            ->with('success', 'Applicant record created successfully.');
    }

    public function edit(Applicant $admission): Response
    {
        return Inertia::render('Admissions/Form', [
            'applicant' => $this->payload($admission->load(['program', 'documents', 'convertedStudent'])),
            'programs' => $this->programOptions(),
            'nextApplicationNo' => null,
        ]);
    }

    public function update(Request $request, Applicant $admission, SettingsService $settings): RedirectResponse
    {
        abort_if($admission->converted_student_id, 422, 'Accepted applicants cannot be edited after conversion.');

        $data = $this->validateApplicant($request, $settings, $admission);

        DB::transaction(function () use ($admission, $data, $request) {
            $admission->update($data['applicant']);
            $this->storeDocuments($admission, $request);
        });

        return redirect()
            ->route('admissions.edit', $admission)
            ->with('success', 'Applicant record updated successfully.');
    }

    public function accept(Request $request, Applicant $admission, SettingsService $settings): RedirectResponse
    {
        abort_if($admission->converted_student_id, 422, 'This applicant was already converted to a student.');

        $validated = $request->validate([
            'student_no' => ['nullable', 'string', 'max:30', Rule::unique('students', 'student_no')],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = DB::transaction(function () use ($admission, $settings, $validated, $request) {
            $photoPath = null;

            if ($admission->photo_path && Storage::disk('public')->exists($admission->photo_path)) {
                $photoPath = 'student-photos/'.basename($admission->photo_path);
                if ($photoPath === $admission->photo_path || Storage::disk('public')->exists($photoPath)) {
                    $photoPath = 'student-photos/'.uniqid('student_', true).'.'.pathinfo($admission->photo_path, PATHINFO_EXTENSION);
                }
                Storage::disk('public')->copy($admission->photo_path, $photoPath);
            }

            $student = Student::create([
                'student_no' => ($validated['student_no'] ?? null) ?: $this->nextNumber($settings->get('prefix_student'), 'students', 'student_no'),
                'first_name' => $admission->first_name,
                'middle_name' => $admission->middle_name,
                'last_name' => $admission->last_name,
                'birth_date' => $admission->birth_date,
                'sex' => $admission->sex ?: 'Male',
                'photo_path' => $photoPath,
                'student_type' => 'New',
                'status' => 'Active',
                'created_by' => $request->user()->id,
            ]);

            if ($admission->contact_no || $admission->email) {
                $student->contacts()->create([
                    'mobile_no' => $admission->contact_no,
                    'email' => $admission->email,
                    'is_primary' => true,
                ]);
            }

            if ($admission->address_line) {
                $student->addresses()->create([
                    'address_type' => 'Home',
                    'address_line' => $admission->address_line,
                ]);
            }

            if ($admission->guardian_name) {
                $student->guardians()->create([
                    'guardian_type' => 'Guardian',
                    'full_name' => $admission->guardian_name,
                    'contact_no' => $admission->guardian_contact_no,
                ]);
            }

            $admission->update([
                'status' => 'Accepted',
                'remarks' => $validated['remarks'] ?? $admission->remarks,
                'converted_student_id' => $student->id,
            ]);

            return $student;
        });

        return redirect()
            ->route('students.edit', $student)
            ->with('success', 'Applicant accepted and converted to student successfully.');
    }

    public function reject(Request $request, Applicant $admission): RedirectResponse
    {
        abort_if($admission->converted_student_id, 422, 'Accepted applicants cannot be rejected.');

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $admission->update([
            'status' => 'Rejected',
            'remarks' => $validated['remarks'] ?? $admission->remarks,
        ]);

        return redirect()
            ->route('admissions.index')
            ->with('success', 'Applicant marked as rejected.');
    }

    private function validateApplicant(Request $request, SettingsService $settings, ?Applicant $applicant = null): array
    {
        $validated = $request->validate([
            'application_no' => ['nullable', 'string', 'max:30', Rule::unique('applicants', 'application_no')->ignore($applicant)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date'],
            'sex' => ['required', Rule::in(['Male', 'Female'])],
            'program_id' => ['nullable', 'exists:programs,id'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'contact_no' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_contact_no' => ['nullable', 'string', 'max:30'],
            'application_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['Pending', 'For Review', 'Accepted', 'Rejected'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:5120'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:10240'],
        ]);

        $applicantData = collect($validated)
            ->only([
                'application_no',
                'first_name',
                'middle_name',
                'last_name',
                'birth_date',
                'sex',
                'program_id',
                'previous_school',
                'contact_no',
                'email',
                'address_line',
                'guardian_name',
                'guardian_contact_no',
                'application_date',
                'status',
                'remarks',
            ])
            ->all();

        $applicantData['application_no'] = $applicantData['application_no']
            ?: $this->nextNumber($settings->get('prefix_application'), 'applicants', 'application_no');

        if ($request->hasFile('photo')) {
            if ($applicant?->photo_path) {
                Storage::disk('public')->delete($applicant->photo_path);
            }

            $applicantData['photo_path'] = $request->file('photo')->store('applicant-photos', 'public');
        }

        return ['applicant' => $applicantData];
    }

    private function storeDocuments(Applicant $applicant, Request $request): void
    {
        foreach ($request->file('documents', []) as $file) {
            $applicant->documents()->create([
                'requirement_type' => 'Admission Requirement',
                'file_path' => $file->store('applicant-documents', 'public'),
                'original_name' => $file->getClientOriginalName(),
                'status' => 'Submitted',
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }

    private function programOptions(): array
    {
        return Program::query()
            ->where('status', 'Active')
            ->orderBy('program_name')
            ->get(['id', 'program_code', 'program_name'])
            ->map(fn (Program $program) => [
                'id' => $program->id,
                'label' => trim($program->program_code.' - '.$program->program_name, ' -'),
            ])
            ->all();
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

    private function payload(Applicant $applicant): array
    {
        return [
            'id' => $applicant->id,
            'application_no' => $applicant->application_no,
            'first_name' => $applicant->first_name,
            'middle_name' => $applicant->middle_name,
            'last_name' => $applicant->last_name,
            'birth_date' => $applicant->birth_date?->format('Y-m-d'),
            'sex' => $applicant->sex,
            'program_id' => $applicant->program_id,
            'program' => $applicant->program ? [
                'id' => $applicant->program->id,
                'program_code' => $applicant->program->program_code,
                'program_name' => $applicant->program->program_name,
            ] : null,
            'previous_school' => $applicant->previous_school,
            'contact_no' => $applicant->contact_no,
            'email' => $applicant->email,
            'address_line' => $applicant->address_line,
            'guardian_name' => $applicant->guardian_name,
            'guardian_contact_no' => $applicant->guardian_contact_no,
            'application_date' => $applicant->application_date?->format('Y-m-d'),
            'status' => $applicant->status,
            'remarks' => $applicant->remarks,
            'photo_url' => $applicant->photo_path ? '/storage/'.$applicant->photo_path : null,
            'converted_student_id' => $applicant->converted_student_id,
            'converted_student_no' => $applicant->convertedStudent?->student_no,
            'documents' => $applicant->documents->map(fn ($document) => [
                'id' => $document->id,
                'original_name' => $document->original_name,
                'status' => $document->status,
                'url' => '/storage/'.$document->file_path,
            ])->values()->all(),
            'documents_count' => $applicant->documents->count(),
        ];
    }
}
