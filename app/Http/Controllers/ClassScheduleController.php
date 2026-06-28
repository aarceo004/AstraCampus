<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use App\Models\Faculty;
use App\Models\Room;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Term;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClassScheduleController extends Controller
{
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    private const STATUSES = ['Active', 'Inactive', 'Cancelled'];

    public function index(Request $request, SettingsService $settingsService): Response
    {
        $filters = [
            'term_id' => trim((string) $request->query('term_id', '')),
            'section_id' => trim((string) $request->query('section_id', '')),
            'faculty_id' => trim((string) $request->query('faculty_id', '')),
            'room_id' => trim((string) $request->query('room_id', '')),
            'day_of_week' => trim((string) $request->query('day_of_week', '')),
            'status' => trim((string) $request->query('status', '')),
            'sort' => trim((string) $request->query('sort', 'day_time')),
            'direction' => strtolower(trim((string) $request->query('direction', 'asc'))) === 'desc' ? 'desc' : 'asc',
        ];

        if (! in_array($filters['sort'], ['day_time', 'start_time', 'status'], true)) {
            $filters['sort'] = 'day_time';
        }

        $scheduleQuery = $this->filteredScheduleQuery($filters);

        $schedules = (clone $scheduleQuery)
            ->when($filters['sort'] === 'day_time', fn (Builder $query) => $query
                ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END ".strtoupper($filters['direction']))
                ->orderBy('start_time', $filters['direction']))
            ->when($filters['sort'] === 'start_time', fn (Builder $query) => $query->orderBy('start_time', $filters['direction']))
            ->when($filters['sort'] === 'status', fn (Builder $query) => $query->orderBy('status', $filters['direction'])->orderBy('day_of_week'))
            ->paginate($settingsService->rowsPerPage())
            ->withQueryString()
            ->through(fn (ClassSchedule $schedule) => $this->payload($schedule));

        $calendarSchedules = (clone $scheduleQuery)
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 WHEN 'Sunday' THEN 7 ELSE 8 END")
            ->orderBy('start_time')
            ->get()
            ->map(fn (ClassSchedule $schedule) => $this->payload($schedule))
            ->values();

        return Inertia::render('Schedules/Index', [
            'schedules' => $schedules,
            'calendarSchedules' => $calendarSchedules,
            'filters' => $filters,
            'options' => $this->options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Schedules/Form', [
            'schedule' => null,
            'defaults' => [
                'term_id' => $this->validDefaultId($request, 'term_id', Term::class),
                'section_id' => $this->validDefaultId($request, 'section_id', Section::class),
                'faculty_id' => $this->validDefaultId($request, 'faculty_id', Faculty::class),
                'room_id' => $this->validDefaultId($request, 'room_id', Room::class),
                'day_of_week' => in_array($request->query('day_of_week'), self::DAYS, true) ? $request->query('day_of_week') : 'Monday',
                'start_time' => preg_match('/^\d{2}:\d{2}$/', (string) $request->query('start_time')) ? $request->query('start_time') : '08:00',
                'end_time' => preg_match('/^\d{2}:\d{2}$/', (string) $request->query('end_time')) ? $request->query('end_time') : '09:30',
            ],
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->ensureNoConflicts($data);

        $schedule = ClassSchedule::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('schedules.edit', $schedule)
            ->with('success', 'Class schedule created successfully.');
    }

    public function edit(ClassSchedule $schedule): Response
    {
        return Inertia::render('Schedules/Form', [
            'schedule' => $this->payload($schedule->load(['term.schoolYear', 'section', 'subject', 'faculty', 'room'])),
            'options' => $this->options(),
        ]);
    }

    public function update(Request $request, ClassSchedule $schedule): RedirectResponse
    {
        $data = $this->validated($request, $schedule);
        $this->ensureNoConflicts($data, $schedule);

        $schedule->update([
            ...$data,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('schedules.edit', $schedule)
            ->with('success', 'Class schedule updated successfully.');
    }

    private function validated(Request $request, ?ClassSchedule $schedule = null): array
    {
        return Validator::make($request->all(), [
            'term_id' => ['required', 'exists:terms,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'faculty_id' => ['required', 'exists:faculty,id'],
            'room_id' => ['required', 'exists:rooms,id'],
            'day_of_week' => ['required', Rule::in(self::DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ])->validate();
    }

    private function ensureNoConflicts(array $data, ?ClassSchedule $schedule = null): void
    {
        if ($data['status'] !== 'Active') {
            return;
        }

        $base = ClassSchedule::query()
            ->where('term_id', $data['term_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('status', 'Active')
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($schedule, fn (Builder $query) => $query->whereKeyNot($schedule->id));

        $checks = [
            'room_id' => 'Room is already assigned to another active schedule during this time.',
            'faculty_id' => 'Faculty is already assigned to another active schedule during this time.',
            'section_id' => 'Section already has another active schedule during this time.',
        ];

        foreach ($checks as $field => $message) {
            if ((clone $base)->where($field, $data[$field])->exists()) {
                throw ValidationException::withMessages([$field => $message]);
            }
        }
    }

    private function filteredScheduleQuery(array $filters): Builder
    {
        return ClassSchedule::query()
            ->with(['term.schoolYear', 'section', 'subject', 'faculty', 'room'])
            ->when($filters['term_id'], fn (Builder $query, string $value) => $query->where('term_id', $value))
            ->when($filters['section_id'], fn (Builder $query, string $value) => $query->where('section_id', $value))
            ->when($filters['faculty_id'], fn (Builder $query, string $value) => $query->where('faculty_id', $value))
            ->when($filters['room_id'], fn (Builder $query, string $value) => $query->where('room_id', $value))
            ->when($filters['day_of_week'], fn (Builder $query, string $value) => $query->where('day_of_week', $value))
            ->when($filters['status'], fn (Builder $query, string $value) => $query->where('status', $value));
    }

    private function validDefaultId(Request $request, string $field, string $model): string
    {
        $value = trim((string) $request->query($field, ''));

        if ($value === '') {
            return '';
        }

        return $model::query()->whereKey($value)->exists() ? $value : '';
    }

    private function options(): array
    {
        return [
            'days' => self::DAYS,
            'statuses' => self::STATUSES,
            'terms' => Term::query()->with('schoolYear')->orderByDesc('start_date')->get()->map(fn (Term $term) => [
                'id' => $term->id,
                'label' => ($term->schoolYear?->school_year ? $term->schoolYear->school_year.' - ' : '').$term->term_name,
            ])->values(),
            'sections' => Section::query()->where('status', 'Active')->orderBy('section_code')->get(['id', 'section_code', 'section_name'])->map(fn (Section $section) => [
                'id' => $section->id,
                'label' => $section->section_code.' - '.$section->section_name,
            ])->values(),
            'subjects' => Subject::query()->where('status', 'Active')->orderBy('subject_code')->get(['id', 'subject_code', 'subject_name'])->map(fn (Subject $subject) => [
                'id' => $subject->id,
                'label' => $subject->subject_code.' - '.$subject->subject_name,
            ])->values(),
            'faculty' => Faculty::query()->where('status', 'Active')->orderBy('last_name')->get(['id', 'employee_no', 'first_name', 'middle_name', 'last_name'])->map(fn (Faculty $faculty) => [
                'id' => $faculty->id,
                'label' => $faculty->employee_no.' - '.$faculty->full_name,
            ])->values(),
            'rooms' => Room::query()->where('status', 'Active')->orderBy('room_code')->get(['id', 'room_code', 'room_name'])->map(fn (Room $room) => [
                'id' => $room->id,
                'label' => $room->room_code.' - '.$room->room_name,
            ])->values(),
        ];
    }

    private function payload(ClassSchedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'term_id' => $schedule->term_id,
            'section_id' => $schedule->section_id,
            'subject_id' => $schedule->subject_id,
            'faculty_id' => $schedule->faculty_id,
            'room_id' => $schedule->room_id,
            'day_of_week' => $schedule->day_of_week,
            'start_time' => $schedule->start_time?->format('H:i'),
            'end_time' => $schedule->end_time?->format('H:i'),
            'status' => $schedule->status,
            'remarks' => $schedule->remarks,
            'term' => ($schedule->term?->schoolYear?->school_year ? $schedule->term->schoolYear->school_year.' - ' : '').$schedule->term?->term_name,
            'section' => $schedule->section?->section_code,
            'subject' => $schedule->subject?->subject_code.' - '.$schedule->subject?->subject_name,
            'faculty' => $schedule->faculty?->full_name,
            'room' => $schedule->room?->room_code,
            'time' => $schedule->start_time?->format('g:i A').' - '.$schedule->end_time?->format('g:i A'),
        ];
    }
}
