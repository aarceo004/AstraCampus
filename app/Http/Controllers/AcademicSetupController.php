<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\GradingPeriod;
use App\Models\Program;
use App\Models\Room;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicSetupController extends Controller
{
    private const RESOURCES = [
        'departments' => Department::class,
        'programs' => Program::class,
        'school-years' => SchoolYear::class,
        'terms' => Term::class,
        'grading-periods' => GradingPeriod::class,
        'subjects' => Subject::class,
        'sections' => Section::class,
        'rooms' => Room::class,
    ];

    public function index(Request $request): Response
    {
        $tab = array_key_exists($request->query('tab', 'departments'), self::RESOURCES)
            ? $request->query('tab', 'departments')
            : 'departments';

        return Inertia::render('AcademicSetup/Index', [
            'activeTab' => $tab,
            'records' => [
                'departments' => Department::query()->orderBy('department_name')->get(),
                'programs' => Program::query()->with('department')->orderBy('program_name')->get(),
                'school-years' => SchoolYear::query()->orderByDesc('school_year')->get(),
                'terms' => Term::query()->with('schoolYear')->orderByDesc('start_date')->get(),
                'grading-periods' => GradingPeriod::query()->with('term.schoolYear')->orderBy('period_code')->get(),
                'subjects' => Subject::query()->orderBy('subject_code')->get(),
                'sections' => Section::query()->with('program')->orderBy('section_code')->get(),
                'rooms' => Room::query()->orderBy('room_code')->get(),
            ],
            'options' => [
                'departments' => Department::query()->where('status', 'Active')->orderBy('department_name')->get(['id', 'department_code', 'department_name']),
                'programs' => Program::query()->where('status', 'Active')->orderBy('program_name')->get(['id', 'program_code', 'program_name']),
                'schoolYears' => SchoolYear::query()->where('status', 'Open')->orderByDesc('school_year')->get(['id', 'school_year']),
                'terms' => Term::query()->with('schoolYear')->where('status', 'Open')->orderByDesc('start_date')->get()->map(fn (Term $term) => ['id' => $term->id, 'label' => ($term->schoolYear?->school_year ? $term->schoolYear->school_year.' - ' : '').$term->term_name])->values(),
            ],
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $model = $this->modelFor($resource);
        $data = $this->validated($request, $resource);

        $model::create($data);

        return redirect()
            ->route('academic-setup.index', ['tab' => $resource])
            ->with('success', $this->label($resource).' created successfully.');
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $model = $this->modelFor($resource);
        $record = $model::query()->findOrFail($id);
        $data = $this->validated($request, $resource, $id);

        $record->update($data);

        return redirect()
            ->route('academic-setup.index', ['tab' => $resource])
            ->with('success', $this->label($resource).' updated successfully.');
    }

    public function destroy(string $resource, int $id): RedirectResponse
    {
        $model = $this->modelFor($resource);
        $record = $model::query()->findOrFail($id);

        try {
            $record->delete();
        } catch (QueryException) {
            return back()->withErrors([
                'delete' => 'This record is already used by another module. Set the status to Inactive instead.',
            ]);
        }

        return redirect()
            ->route('academic-setup.index', ['tab' => $resource])
            ->with('success', $this->label($resource).' deleted successfully.');
    }

    private function modelFor(string $resource): string
    {
        abort_unless(array_key_exists($resource, self::RESOURCES), 404);

        return self::RESOURCES[$resource];
    }

    private function validated(Request $request, string $resource, ?int $id = null): array
    {
        $rules = match ($resource) {
            'departments' => [
                'department_code' => ['required', 'string', 'max:30', Rule::unique('departments')->ignore($id)],
                'department_name' => ['required', 'string', 'max:150'],
                'status' => ['required', Rule::in(['Active', 'Inactive'])],
            ],
            'programs' => [
                'department_id' => ['required', 'exists:departments,id'],
                'program_code' => ['required', 'string', 'max:30', Rule::unique('programs')->ignore($id)],
                'program_name' => ['required', 'string', 'max:150'],
                'level_type' => ['required', 'string', 'max:30'],
                'status' => ['required', Rule::in(['Active', 'Inactive'])],
            ],
            'school-years' => [
                'school_year' => ['required', 'string', 'max:20', Rule::unique('school_years')->ignore($id)],
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'status' => ['required', Rule::in(['Open', 'Closed', 'Inactive'])],
            ],
            'terms' => [
                'school_year_id' => ['required', 'exists:school_years,id'],
                'term_code' => [
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('terms')->where(fn ($query) => $query->where('school_year_id', $request->input('school_year_id')))->ignore($id),
                ],
                'term_name' => ['required', 'string', 'max:50'],
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'status' => ['required', Rule::in(['Open', 'Closed', 'Inactive'])],
            ],
            'grading-periods' => [
                'term_id' => ['required', 'exists:terms,id'],
                'period_code' => [
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('grading_periods')->where(fn ($query) => $query->where('term_id', $request->input('term_id')))->ignore($id),
                ],
                'period_name' => ['required', 'string', 'max:100'],
                'weight_percent' => ['required', 'numeric', 'min:0', 'max:100'],
                'status' => ['required', Rule::in(['Open', 'Closed', 'Inactive'])],
            ],
            'subjects' => [
                'subject_code' => ['required', 'string', 'max:30', Rule::unique('subjects')->ignore($id)],
                'subject_name' => ['required', 'string', 'max:150'],
                'description' => ['nullable', 'string', 'max:255'],
                'units' => ['required', 'numeric', 'min:0', 'max:99.99'],
                'subject_type' => ['required', 'string', 'max:30'],
                'status' => ['required', Rule::in(['Active', 'Inactive'])],
            ],
            'sections' => [
                'program_id' => ['required', 'exists:programs,id'],
                'section_code' => ['required', 'string', 'max:30', Rule::unique('sections')->ignore($id)],
                'section_name' => ['required', 'string', 'max:100'],
                'year_level' => ['required', 'integer', 'min:1', 'max:12'],
                'capacity' => ['required', 'integer', 'min:0', 'max:999'],
                'status' => ['required', Rule::in(['Active', 'Inactive'])],
            ],
            'rooms' => [
                'room_code' => ['required', 'string', 'max:30', Rule::unique('rooms')->ignore($id)],
                'room_name' => ['required', 'string', 'max:100'],
                'room_type' => ['nullable', 'string', 'max:30'],
                'capacity' => ['required', 'integer', 'min:0', 'max:999'],
                'status' => ['required', Rule::in(['Active', 'Inactive'])],
            ],
            default => abort(404),
        };

        return Validator::make($request->all(), $rules)->validate();
    }

    private function label(string $resource): string
    {
        return match ($resource) {
            'departments' => 'Department',
            'programs' => 'Program',
            'school-years' => 'School year',
            'terms' => 'Term',
            'grading-periods' => 'Grading period',
            'subjects' => 'Subject',
            'sections' => 'Section',
            'rooms' => 'Room',
            default => 'Record',
        };
    }
}
