import PrimaryButton from '@/Components/PrimaryButton';
import PaginationFooter from '@/Components/PaginationFooter';
import SecondaryButton from '@/Components/SecondaryButton';
import SortableHeader from '@/Components/SortableHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const CALENDAR_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const CALENDAR_START = 7 * 60;
const CALENDAR_END = 21 * 60;
const SLOT_MINUTES = 30;

function Field({ label, children }) {
    return (
        <label className="block text-sm font-medium text-slate-700">
            {label}
            <div className="mt-1">{children}</div>
        </label>
    );
}

function toMinutes(time) {
    if (!time) {
        return CALENDAR_START;
    }

    const [hours, minutes] = time.split(':').map(Number);
    return (hours * 60) + minutes;
}

function toTime(minutes) {
    const hours = Math.floor(minutes / 60).toString().padStart(2, '0');
    const mins = (minutes % 60).toString().padStart(2, '0');
    return `${hours}:${mins}`;
}

function displayHour(minutes) {
    const hour = Math.floor(minutes / 60);
    const label = hour % 12 || 12;
    return `${label}:00 ${hour >= 12 ? 'PM' : 'AM'}`;
}

function scheduleCardClass(status) {
    if (status === 'Cancelled') {
        return 'border-rose-200 bg-rose-600 hover:bg-rose-700';
    }

    if (status === 'Inactive') {
        return 'border-slate-300 bg-slate-500 hover:bg-slate-600';
    }

    return 'border-blue-200 bg-blue-700 hover:bg-blue-800';
}

function cleanQuery(values) {
    return Object.fromEntries(Object.entries(values).filter(([, value]) => value !== undefined && value !== null && value !== ''));
}

function ScheduleCalendar({ schedules = [], filters = {} }) {
    const totalMinutes = CALENDAR_END - CALENDAR_START;
    const hourMarkers = Array.from({ length: ((CALENDAR_END - CALENDAR_START) / 60) + 1 }, (_, index) => CALENDAR_START + (index * 60));
    const grouped = CALENDAR_DAYS.reduce((items, day) => ({ ...items, [day]: schedules.filter((schedule) => schedule.day_of_week === day) }), {});

    const addSchedule = (event, day) => {
        const rect = event.currentTarget.getBoundingClientRect();
        const clickedMinutes = CALENDAR_START + Math.round((((event.clientY - rect.top) / rect.height) * totalMinutes) / SLOT_MINUTES) * SLOT_MINUTES;
        const start = Math.min(Math.max(clickedMinutes, CALENDAR_START), CALENDAR_END - SLOT_MINUTES);
        const end = Math.min(start + 90, CALENDAR_END);

        router.get(route('schedules.create', cleanQuery({
            term_id: filters.term_id,
            section_id: filters.section_id,
            faculty_id: filters.faculty_id,
            room_id: filters.room_id,
            day_of_week: day,
            start_time: toTime(start),
            end_time: toTime(end),
        })));
    };

    return (
        <div className="sw-panel overflow-hidden print:border-0 print:shadow-none">
            <div className="border-b border-slate-100 px-5 py-4 print:px-0">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div className="text-base font-bold text-slate-900">Weekly Calendar</div>
                        <p className="text-sm text-slate-500 print:hidden">Click any open space to add a schedule for that day and time.</p>
                    </div>
                    <div className="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold uppercase text-slate-600 print:bg-white print:text-slate-700">
                        {schedules.length} schedule{schedules.length === 1 ? '' : 's'}
                    </div>
                </div>
            </div>
            <div className="overflow-x-auto">
                <div className="min-w-[1080px] p-4 print:min-w-0 print:p-0">
                    <div className="grid grid-cols-[86px_repeat(7,minmax(130px,1fr))] overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div className="border-b border-r border-slate-200 bg-slate-50 p-3 text-xs font-bold uppercase text-slate-500">Time</div>
                        {CALENDAR_DAYS.map((day) => (
                            <div key={day} className="border-b border-r border-slate-200 bg-slate-50 p-3 text-center text-xs font-bold uppercase text-slate-600 last:border-r-0">
                                {day.slice(0, 3)}
                            </div>
                        ))}

                        <div className="relative h-[760px] border-r border-slate-200 bg-slate-50">
                            {hourMarkers.map((minutes) => (
                                <div
                                    key={minutes}
                                    className="absolute right-2 -translate-y-2 text-[11px] font-semibold text-slate-400"
                                    style={{ top: `${((minutes - CALENDAR_START) / totalMinutes) * 100}%` }}
                                >
                                    {displayHour(minutes)}
                                </div>
                            ))}
                        </div>

                        {CALENDAR_DAYS.map((day) => (
                            <div
                                key={day}
                                onClick={(event) => addSchedule(event, day)}
                                className="relative h-[760px] cursor-pointer border-r border-slate-200 bg-white text-left transition hover:bg-blue-50/40 last:border-r-0"
                            >
                                {hourMarkers.map((minutes) => (
                                    <span
                                        key={minutes}
                                        className="pointer-events-none absolute left-0 right-0 border-t border-slate-100"
                                        style={{ top: `${((minutes - CALENDAR_START) / totalMinutes) * 100}%` }}
                                    />
                                ))}

                                {grouped[day].map((schedule) => {
                                    const start = Math.max(toMinutes(schedule.start_time), CALENDAR_START);
                                    const end = Math.min(toMinutes(schedule.end_time), CALENDAR_END);
                                    const top = ((start - CALENDAR_START) / totalMinutes) * 100;
                                    const height = Math.max(((end - start) / totalMinutes) * 100, 5);

                                    return (
                                        <Link
                                            key={schedule.id}
                                            href={route('schedules.edit', schedule.id)}
                                            onClick={(event) => event.stopPropagation()}
                                            className={`absolute left-1 right-1 z-10 overflow-hidden rounded-lg border p-2 text-xs text-white shadow-sm transition print:bg-white print:text-slate-900 ${scheduleCardClass(schedule.status)}`}
                                            style={{ top: `${top}%`, height: `${height}%` }}
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div className="font-black">{schedule.subject}</div>
                                                <span className="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px] font-bold uppercase print:bg-slate-100">{schedule.status}</span>
                                            </div>
                                            <div className="mt-1 opacity-90">{schedule.time}</div>
                                            <div className="truncate opacity-90">{schedule.section} - {schedule.room}</div>
                                            <div className="truncate opacity-80">{schedule.faculty}</div>
                                        </Link>
                                    );
                                })}
                            </div>
                        ))}
                    </div>
                </div>
                {schedules.length === 0 && (
                    <div className="border-t border-slate-100 px-5 py-8 text-center text-sm text-slate-500">
                        No schedules to display in the current calendar filters.
                    </div>
                )}
            </div>
        </div>
    );
}

export default function Index({ schedules, calendarSchedules, filters, options }) {
    const { data, setData, get, processing } = useForm(filters);
    const [view, setView] = useState('calendar');
    const selectClass = 'w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500';

    const submit = (event) => {
        event.preventDefault();
        get(route('schedules.index'), { preserveScroll: true, preserveState: true });
    };

    const reset = () => router.get(route('schedules.index'), {}, { preserveScroll: true });

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-semibold">Scheduling</h2>
                        <p className="text-sm text-slate-500">Manage class schedules, faculty assignments, room assignments, and time conflicts.</p>
                    </div>
                    <Link href={route('schedules.create')}>
                        <PrimaryButton>Add Schedule</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Scheduling" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 py-8 print:max-w-none print:px-0 print:py-0">
                <div className="hidden print:block">
                    <div className="text-sm font-bold uppercase tracking-wide text-blue-700">AstraCampus Schedule Calendar</div>
                    <h1 className="mt-1 text-2xl font-black text-slate-900">Weekly Class Schedule</h1>
                    <p className="mt-1 text-sm text-slate-500">Generated from the current scheduling filters.</p>
                </div>

                <form onSubmit={submit} className="sw-panel grid gap-3 p-4 print:hidden md:grid-cols-3 xl:grid-cols-6">
                    <Field label="Term">
                        <select value={data.term_id || ''} onChange={(event) => setData('term_id', event.target.value)} className={selectClass}>
                            <option value="">All terms</option>
                            {options.terms.map((term) => <option key={term.id} value={term.id}>{term.label}</option>)}
                        </select>
                    </Field>
                    <Field label="Section">
                        <select value={data.section_id || ''} onChange={(event) => setData('section_id', event.target.value)} className={selectClass}>
                            <option value="">All sections</option>
                            {options.sections.map((section) => <option key={section.id} value={section.id}>{section.label}</option>)}
                        </select>
                    </Field>
                    <Field label="Faculty">
                        <select value={data.faculty_id || ''} onChange={(event) => setData('faculty_id', event.target.value)} className={selectClass}>
                            <option value="">All faculty</option>
                            {options.faculty.map((faculty) => <option key={faculty.id} value={faculty.id}>{faculty.label}</option>)}
                        </select>
                    </Field>
                    <Field label="Room">
                        <select value={data.room_id || ''} onChange={(event) => setData('room_id', event.target.value)} className={selectClass}>
                            <option value="">All rooms</option>
                            {options.rooms.map((room) => <option key={room.id} value={room.id}>{room.label}</option>)}
                        </select>
                    </Field>
                    <Field label="Day">
                        <select value={data.day_of_week || ''} onChange={(event) => setData('day_of_week', event.target.value)} className={selectClass}>
                            <option value="">All days</option>
                            {options.days.map((day) => <option key={day}>{day}</option>)}
                        </select>
                    </Field>
                    <Field label="Status">
                        <select value={data.status || ''} onChange={(event) => setData('status', event.target.value)} className={selectClass}>
                            <option value="">All statuses</option>
                            {options.statuses.map((status) => <option key={status}>{status}</option>)}
                        </select>
                    </Field>
                    <div className="flex items-end gap-2 md:col-span-3 xl:col-span-6">
                        <PrimaryButton disabled={processing}>Apply Filters</PrimaryButton>
                        <SecondaryButton type="button" onClick={reset}>Reset</SecondaryButton>
                    </div>
                </form>

                <div className="flex flex-wrap justify-end gap-2 print:hidden">
                    {view === 'calendar' && (
                        <SecondaryButton type="button" onClick={() => window.print()}>
                            Print Calendar
                        </SecondaryButton>
                    )}
                    <div className="inline-flex rounded-lg border border-slate-200 bg-white p-1 shadow-sm">
                        {['calendar', 'list'].map((mode) => (
                            <button
                                key={mode}
                                type="button"
                                onClick={() => setView(mode)}
                                className={`rounded-md px-4 py-2 text-sm font-bold capitalize transition ${view === mode ? 'bg-blue-700 text-white' : 'text-slate-600 hover:bg-slate-100'}`}
                            >
                                {mode} View
                            </button>
                        ))}
                    </div>
                </div>

                {view === 'calendar' ? (
                    <ScheduleCalendar schedules={calendarSchedules} filters={filters} />
                ) : (
                    <div className="sw-panel overflow-hidden">
                        <div className="overflow-x-auto">
                            <table className="min-w-full">
                                <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                    <tr>
                                        <SortableHeader routeName="schedules.index" filters={filters} sort="day_time" currentSort={filters.sort} currentDirection={filters.direction}>Day / Time</SortableHeader>
                                        <th className="p-3">Section</th>
                                        <th className="p-3">Subject</th>
                                        <th className="p-3">Faculty</th>
                                        <th className="p-3">Room</th>
                                        <th className="p-3">Term</th>
                                        <SortableHeader routeName="schedules.index" filters={filters} sort="status" currentSort={filters.sort} currentDirection={filters.direction}>Status</SortableHeader>
                                        <th className="p-3"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {schedules.data.map((schedule) => (
                                        <tr key={schedule.id} className="border-t">
                                            <td className="p-3">
                                                <div className="font-bold text-slate-900">{schedule.day_of_week}</div>
                                                <div className="text-sm text-slate-500">{schedule.time}</div>
                                            </td>
                                            <td className="p-3 text-sm">{schedule.section}</td>
                                            <td className="p-3 text-sm">{schedule.subject}</td>
                                            <td className="p-3 text-sm">{schedule.faculty}</td>
                                            <td className="p-3 text-sm">{schedule.room}</td>
                                            <td className="p-3 text-sm">{schedule.term}</td>
                                            <td className="p-3 text-sm">{schedule.status}</td>
                                            <td className="p-3 text-right">
                                                <Link className="font-bold text-blue-700" href={route('schedules.edit', schedule.id)}>Edit</Link>
                                            </td>
                                        </tr>
                                    ))}
                                    {schedules.data.length === 0 && (
                                        <tr>
                                            <td colSpan="8" className="p-8 text-center text-slate-500">No schedules found.</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <PaginationFooter paginator={schedules} label="schedules" />
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
