<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FacultyController extends Controller
{
    private const STATUSES = ['Active', 'Inactive'];

    public function index(Request $request, SettingsService $settingsService): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'department_id' => trim((string) $request->query('department_id', '')),
            'status' => trim((string) $request->query('status', 'Active')),
            'sort' => trim((string) $request->query('sort', 'name')),
            'direction' => strtolower(trim((string) $request->query('direction', 'asc'))) === 'desc' ? 'desc' : 'asc',
        ];

        if (! in_array($filters['sort'], ['name', 'employee_no', 'status', 'active_load'], true)) {
            $filters['sort'] = 'name';
        }

        $faculty = Faculty::query()
            ->with('department')
            ->withCount(['schedules as active_schedule_count' => fn (Builder $query) => $query->where('status', 'Active')])
            ->when($filters['search'], function (Builder $query, string $value): void {
                $query->where(function (Builder $query) use ($value): void {
                    $query
                        ->where('employee_no', 'like', "%{$value}%")
                        ->orWhere('first_name', 'like', "%{$value}%")
                        ->orWhere('middle_name', 'like', "%{$value}%")
                        ->orWhere('last_name', 'like', "%{$value}%")
                        ->orWhere('email', 'like', "%{$value}%");
                });
            })
            ->when($filters['department_id'], fn (Builder $query, string $value) => $query->where('department_id', $value))
            ->when($filters['status'], fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['sort'] === 'name', fn (Builder $query) => $query->orderBy('last_name', $filters['direction'])->orderBy('first_name', $filters['direction']))
            ->when($filters['sort'] === 'employee_no', fn (Builder $query) => $query->orderBy('employee_no', $filters['direction']))
            ->when($filters['sort'] === 'status', fn (Builder $query) => $query->orderBy('status', $filters['direction'])->orderBy('last_name'))
            ->when($filters['sort'] === 'active_load', fn (Builder $query) => $query->orderBy('active_schedule_count', $filters['direction'])->orderBy('last_name'))
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString()
            ->through(fn (Faculty $faculty) => $this->payload($faculty));

        return Inertia::render('Faculty/Index', [
            'faculty' => $faculty,
            'filters' => $filters,
            'options' => $this->options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Faculty/Form', [
            'faculty' => null,
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $faculty = Faculty::create($this->validated($request));

        return redirect()
            ->route('faculty.edit', $faculty)
            ->with('success', 'Faculty record created successfully.');
    }

    public function edit(Faculty $faculty): Response
    {
        return Inertia::render('Faculty/Form', [
            'faculty' => $this->payload($faculty->load(['department', 'user'])),
            'options' => $this->options($faculty),
            'schedule_load' => $this->scheduleLoad($faculty),
        ]);
    }

    public function update(Request $request, Faculty $faculty): RedirectResponse
    {
        $faculty->update($this->validated($request, $faculty));

        return redirect()
            ->route('faculty.edit', $faculty)
            ->with('success', 'Faculty record updated successfully.');
    }

    private function validated(Request $request, ?Faculty $faculty = null): array
    {
        return $request->validate([
            'employee_no' => ['required', 'string', 'max:30', Rule::unique('faculty', 'employee_no')->ignore($faculty)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'email' => ['nullable', 'email', 'max:150'],
            'contact_no' => ['nullable', 'string', 'max:30'],
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('faculty', 'user_id')->ignore($faculty)],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
    }

    private function options(?Faculty $faculty = null): array
    {
        return [
            'statuses' => self::STATUSES,
            'departments' => Department::query()
                ->where('status', 'Active')
                ->orderBy('department_code')
                ->get(['id', 'department_code', 'department_name'])
                ->map(fn (Department $department) => [
                    'id' => $department->id,
                    'label' => $department->department_code.' - '.$department->department_name,
                ])
                ->values(),
            'users' => $this->availableFacultyUsers($faculty),
        ];
    }

    private function availableFacultyUsers(?Faculty $faculty = null)
    {
        $usedUserIds = Faculty::query()
            ->whereNotNull('user_id')
            ->when($faculty, fn (Builder $query) => $query->whereKeyNot($faculty->id))
            ->pluck('user_id')
            ->all();

        return User::query()
            ->where('role', User::ROLE_FACULTY)
            ->where('status', User::STATUS_ACTIVE)
            ->when($usedUserIds !== [], fn (Builder $query) => $query->whereNotIn('id', $usedUserIds))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'label' => $user->name.' - '.$user->email,
            ])
            ->values();
    }

    private function payload(Faculty $faculty): array
    {
        return [
            'id' => $faculty->id,
            'employee_no' => $faculty->employee_no,
            'first_name' => $faculty->first_name,
            'middle_name' => $faculty->middle_name,
            'last_name' => $faculty->last_name,
            'full_name' => $faculty->full_name,
            'department_id' => $faculty->department_id,
            'department' => $faculty->department?->department_code,
            'email' => $faculty->email,
            'contact_no' => $faculty->contact_no,
            'user_id' => $faculty->user_id,
            'user' => $faculty->user?->email,
            'status' => $faculty->status,
            'active_schedule_count' => $faculty->active_schedule_count ?? $faculty->schedules()->where('status', 'Active')->count(),
        ];
    }

    private function scheduleLoad(Faculty $faculty): array
    {
        return ClassSchedule::query()
            ->with(['term.schoolYear', 'section', 'subject', 'room'])
            ->where('faculty_id', $faculty->id)
            ->where('status', 'Active')
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END")
            ->orderBy('start_time')
            ->get()
            ->map(fn (ClassSchedule $schedule) => [
                'id' => $schedule->id,
                'term' => ($schedule->term?->schoolYear?->school_year ? $schedule->term->schoolYear->school_year.' - ' : '').$schedule->term?->term_name,
                'section' => $schedule->section?->section_code,
                'subject' => $schedule->subject?->subject_code.' - '.$schedule->subject?->subject_name,
                'day' => $schedule->day_of_week,
                'time' => $schedule->start_time?->format('g:i A').' - '.$schedule->end_time?->format('g:i A'),
                'room' => $schedule->room?->room_code,
            ])
            ->values()
            ->all();
    }
}
