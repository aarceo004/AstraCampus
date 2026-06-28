import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useMemo } from 'react';

const statuses = ['Present', 'Absent', 'Late', 'Excused'];
const statusClass = {
    Present: 'border-green-200 bg-green-50 text-green-700',
    Absent: 'border-red-200 bg-red-50 text-red-700',
    Late: 'border-amber-200 bg-amber-50 text-amber-700',
    Excused: 'border-blue-200 bg-blue-50 text-blue-700',
};

function Field({ label, error, children }) {
    return (
        <div>
            <InputLabel value={label} />
            <div className="mt-1">{children}</div>
            <InputError message={error} className="mt-1" />
        </div>
    );
}

export default function Index({ filters, session, students, options }) {
    const filterForm = useForm({
        attendance_date: filters.attendance_date || new Date().toISOString().slice(0, 10),
        term_id: filters.term_id || '',
        section_id: filters.section_id || '',
        subject_id: filters.subject_id || '',
    });

    const { data, setData, post, processing, errors } = useForm({
        attendance_date: filters.attendance_date || new Date().toISOString().slice(0, 10),
        term_id: filters.term_id || '',
        section_id: filters.section_id || '',
        subject_id: filters.subject_id || '',
        session_label: session?.session_label || '',
        remarks: session?.remarks || '',
        students: students || [],
    });

    const summary = useMemo(() => statuses.reduce((counts, status) => ({
        ...counts,
        [status]: data.students.filter((student) => student.status === status).length,
    }), {}), [data.students]);

    const loadRoster = (event) => {
        event.preventDefault();
        filterForm.get(route('attendance.index'), { preserveState: false });
    };

    const setStudent = (index, key, value) => {
        const rows = [...data.students];
        rows[index] = { ...rows[index], [key]: value };
        setData('students', rows);
    };

    const markAll = (status) => {
        setData('students', data.students.map((student) => ({ ...student, status })));
    };

    const save = (event) => {
        event.preventDefault();
        post(route('attendance.store'), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">Attendance</h2>
                    <p className="text-sm text-slate-500">Daily attendance by term, section, and subject.</p>
                </div>
            }
        >
            <Head title="Attendance" />
            <div className="mx-auto max-w-7xl space-y-5 px-4 py-8">
                <form onSubmit={loadRoster} className="sw-panel p-5">
                    <div className="mb-4">
                        <h3 className="text-base font-bold text-slate-900">Class Selection</h3>
                        <p className="text-sm text-slate-500">Choose a class context to load enrolled students.</p>
                    </div>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <Field label="Attendance Date">
                            <TextInput type="date" value={filterForm.data.attendance_date} onChange={(event) => filterForm.setData('attendance_date', event.target.value)} className="w-full" />
                        </Field>
                        <Field label="Term">
                            <select value={filterForm.data.term_id} onChange={(event) => filterForm.setData('term_id', event.target.value)} className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Select term</option>
                                {options.terms.map((term) => <option key={term.id} value={term.id}>{term.label}</option>)}
                            </select>
                        </Field>
                        <Field label="Section">
                            <select value={filterForm.data.section_id} onChange={(event) => filterForm.setData('section_id', event.target.value)} className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">All / no section</option>
                                {options.sections.map((section) => <option key={section.id} value={section.id}>{section.label}</option>)}
                            </select>
                        </Field>
                        <Field label="Subject">
                            <select value={filterForm.data.subject_id} onChange={(event) => filterForm.setData('subject_id', event.target.value)} className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Select subject</option>
                                {options.subjects.map((subject) => <option key={subject.id} value={subject.id}>{subject.label}</option>)}
                            </select>
                        </Field>
                    </div>
                    <div className="mt-5 flex justify-end">
                        <PrimaryButton disabled={filterForm.processing}>Load Roster</PrimaryButton>
                    </div>
                </form>

                <form onSubmit={save} className="space-y-5">
                    <section className="sw-panel p-5">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 className="text-base font-bold text-slate-900">Attendance Sheet</h3>
                                <p className="text-sm text-slate-500">{session ? 'Existing attendance loaded. Changes will update the saved sheet.' : 'New attendance sheet for the selected class context.'}</p>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {statuses.map((status) => (
                                    <button key={status} type="button" onClick={() => markAll(status)} className={`rounded-md border px-3 py-2 text-xs font-bold ${statusClass[status]}`}>
                                        Mark all {status}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <InputError message={errors.students} className="mt-3" />
                        <div className="mt-4 grid gap-3 md:grid-cols-4">
                            {statuses.map((status) => (
                                <div key={status} className={`rounded-md border p-3 text-sm ${statusClass[status]}`}>
                                    <div className="text-xs font-bold uppercase">{status}</div>
                                    <div className="text-2xl font-black">{summary[status] || 0}</div>
                                </div>
                            ))}
                        </div>

                        <div className="mt-5 grid gap-4 md:grid-cols-2">
                            <Field label="Session Label" error={errors.session_label}>
                                <TextInput value={data.session_label} onChange={(event) => setData('session_label', event.target.value)} className="w-full" placeholder="AM class, Lab session, etc." />
                            </Field>
                            <Field label="Remarks" error={errors.remarks}>
                                <TextInput value={data.remarks} onChange={(event) => setData('remarks', event.target.value)} className="w-full" />
                            </Field>
                        </div>
                    </section>

                    <section className="sw-panel overflow-x-auto">
                        <table className="min-w-full">
                            <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="p-3">Student</th>
                                    <th className="p-3">Status</th>
                                    <th className="p-3">Time In</th>
                                    <th className="p-3">Time Out</th>
                                    <th className="p-3">Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                {data.students.map((student, index) => (
                                    <tr key={`${student.student_id}-${student.enrollment_header_id}`} className="border-t">
                                        <td className="p-3">
                                            <div className="font-semibold">{student.name}</div>
                                            <div className="text-xs text-slate-500">{student.student_no}</div>
                                        </td>
                                        <td className="p-3">
                                            <select value={student.status} onChange={(event) => setStudent(index, 'status', event.target.value)} className={`rounded-md border text-sm font-bold ${statusClass[student.status] || ''}`}>
                                                {statuses.map((status) => <option key={status}>{status}</option>)}
                                            </select>
                                        </td>
                                        <td className="p-3"><TextInput type="time" value={student.time_in || ''} onChange={(event) => setStudent(index, 'time_in', event.target.value)} /></td>
                                        <td className="p-3"><TextInput type="time" value={student.time_out || ''} onChange={(event) => setStudent(index, 'time_out', event.target.value)} /></td>
                                        <td className="p-3"><TextInput value={student.remarks || ''} onChange={(event) => setStudent(index, 'remarks', event.target.value)} className="w-full" /></td>
                                    </tr>
                                ))}
                                {data.students.length === 0 && (
                                    <tr>
                                        <td colSpan="5" className="p-8 text-center text-slate-500">
                                            Select date, term, section, and subject, then load roster. Students must be enrolled in the selected subject.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </section>

                    <div className="flex justify-end gap-3">
                        <SecondaryButton type="button" onClick={() => router.visit(route('dashboard'))}>Back</SecondaryButton>
                        <PrimaryButton disabled={processing || data.students.length === 0}>{processing ? 'Saving...' : 'Save Attendance'}</PrimaryButton>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
