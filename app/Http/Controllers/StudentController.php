<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request, SettingsService $settingsService): Response
    {
        $search = trim((string) $request->query('search', ''));
        $sort = trim((string) $request->query('sort', 'name'));
        $direction = strtolower(trim((string) $request->query('direction', 'asc'))) === 'desc' ? 'desc' : 'asc';

        if (! in_array($sort, ['name', 'student_no', 'status', 'created_at'], true)) {
            $sort = 'name';
        }

        $students = Student::query()
            ->with('contacts')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('student_no', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")))
            ->when($sort === 'name', fn ($query) => $query->orderBy('last_name', $direction)->orderBy('first_name', $direction))
            ->when($sort === 'student_no', fn ($query) => $query->orderBy('student_no', $direction))
            ->when($sort === 'status', fn ($query) => $query->orderBy('status', $direction)->orderBy('last_name'))
            ->when($sort === 'created_at', fn ($query) => $query->orderBy('created_at', $direction))
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString()
            ->through(fn (Student $student) => $this->payload($student));

        return Inertia::render('Students/Index', [
            'students' => $students,
            'filters' => [
                'search' => $search,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Students/Form', ['student' => null]);
    }

    public function edit(Student $student): Response
    {
        return Inertia::render('Students/Form', [
            'student' => $this->payload($student->load('contacts', 'guardians', 'addresses')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateStudent($request);
        $student = DB::transaction(function () use ($data, $request) {
            $student = Student::create([...$data['student'], 'created_by' => $request->user()->id]);
            $this->syncDetails($student, $data);

            return $student;
        });

        return redirect()->route('students.edit', $student)->with('success', 'Student record created successfully.');
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $this->validateStudent($request, $student);
        DB::transaction(function () use ($student, $data, $request): void {
            $student->update([...$data['student'], 'updated_by' => $request->user()->id]);
            $this->syncDetails($student, $data);
        });

        return redirect()->route('students.edit', $student)->with('success', 'Student record updated successfully.');
    }

    public function destroy(Request $request, Student $student): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $protectedTables = ['enrollment_header', 'enrollment_headers', 'billing_header', 'billing_headers', 'attendance_details', 'grades'];

        foreach ($protectedTables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('student_id', $student->id)->exists()) {
                return back()->withErrors(['delete' => 'This student has transaction history and cannot be deleted. Update the student status instead.']);
            }
        }

        if ($student->photo_path) {
            Storage::disk('public')->delete($student->photo_path);
        }

        if (Schema::hasTable('student_documents')) {
            foreach (DB::table('student_documents')->where('student_id', $student->id)->pluck('file_path') as $path) {
                Storage::disk('public')->delete($path);
            }
        }

        $student->delete();

        return redirect()->route('students.index')->with('success', 'Student record deleted successfully.');
    }

    private function validateStudent(Request $request, ?Student $student = null): array
    {
        $validated = $request->validate([
            'student_no' => ['required', 'string', 'max:30', Rule::unique('students')->ignore($student)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['required', 'date'],
            'sex' => ['required', Rule::in(['Male', 'Female'])],
            'student_type' => ['required', Rule::in(['New', 'Transferee', 'Continuing', 'Returnee'])],
            'status' => ['required', Rule::in(['Active', 'Inactive', 'Dropped', 'Transferred', 'Graduated'])],
            'photo' => ['nullable', 'image', 'max:5120'],
            'mobile_no' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_type' => ['nullable', 'string', 'max:30'],
            'guardian_contact_no' => ['nullable', 'string', 'max:30'],
        ]);

        $studentData = collect($validated)->only(['student_no', 'first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'sex', 'student_type', 'status'])->all();

        if ($request->hasFile('photo')) {
            if ($student?->photo_path) {
                Storage::disk('public')->delete($student->photo_path);
            }

            $studentData['photo_path'] = $request->file('photo')->store('student-photos', 'public');
        }

        return [
            'student' => $studentData,
            'contact' => collect($validated)->only(['mobile_no', 'email'])->all(),
            'address' => collect($validated)->only(['address_line', 'city'])->all(),
            'guardian' => [
                'full_name' => $validated['guardian_name'] ?? null,
                'guardian_type' => $validated['guardian_type'] ?? 'Guardian',
                'contact_no' => $validated['guardian_contact_no'] ?? null,
            ],
        ];
    }

    private function syncDetails(Student $student, array $data): void
    {
        if (array_filter($data['contact'])) {
            $student->contacts()->updateOrCreate(['is_primary' => true], $data['contact'] + ['is_primary' => true]);
        }

        if (array_filter($data['address'])) {
            $student->addresses()->updateOrCreate(['address_type' => 'Home'], $data['address'] + ['address_type' => 'Home']);
        }

        if ($data['guardian']['full_name']) {
            $student->guardians()->updateOrCreate(['guardian_type' => $data['guardian']['guardian_type']], $data['guardian']);
        }
    }

    private function payload(Student $student): array
    {
        return [
            'id' => $student->id,
            'student_no' => $student->student_no,
            'first_name' => $student->first_name,
            'middle_name' => $student->middle_name,
            'last_name' => $student->last_name,
            'suffix' => $student->suffix,
            'birth_date' => $student->birth_date?->format('Y-m-d'),
            'sex' => $student->sex,
            'student_type' => $student->student_type,
            'status' => $student->status,
            'photo_url' => $student->photo_path ? '/storage/'.$student->photo_path : null,
            'contact' => $student->contacts->firstWhere('is_primary', true),
            'address' => $student->addresses->firstWhere('address_type', 'Home'),
            'guardian' => $student->guardians->first(),
        ];
    }
}
