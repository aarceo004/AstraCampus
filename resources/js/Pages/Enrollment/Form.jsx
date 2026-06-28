import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useMemo } from 'react';

function Field({ label, error, children }) {
    return (
        <div>
            <InputLabel value={label} />
            <div className="mt-1">{children}</div>
            <InputError message={error} className="mt-1" />
        </div>
    );
}

function SelectField({ label, name, data, setData, errors, children, disabled = false }) {
    return (
        <Field label={label} error={errors[name]}>
            <select
                disabled={disabled}
                value={data[name] ?? ''}
                onChange={(event) => setData(name, event.target.value)}
                className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-slate-100"
            >
                {children}
            </select>
        </Field>
    );
}

export default function Form({ enrollment, options, nextEnrollmentNo }) {
    const edit = !!enrollment;
    const locked = enrollment?.status === 'Cancelled';
    const { data, setData, post, patch, processing, errors } = useForm({
        enrollment_no: enrollment?.enrollment_no || nextEnrollmentNo || '',
        student_id: enrollment?.student_id || '',
        term_id: enrollment?.term_id || '',
        program_id: enrollment?.program_id || '',
        section_id: enrollment?.section_id || '',
        enrollment_date: enrollment?.enrollment_date || new Date().toISOString().slice(0, 10),
        year_level: enrollment?.year_level || '',
        status: enrollment?.status === 'Cancelled' ? 'Enrolled' : enrollment?.status || 'Enrolled',
        remarks: enrollment?.remarks || '',
        subject_ids: enrollment?.subject_ids || [],
    });

    const filteredSections = useMemo(() => {
        if (!data.program_id) return options.sections;
        return options.sections.filter((section) => String(section.program_id) === String(data.program_id));
    }, [data.program_id, options.sections]);

    const selectedSubjects = useMemo(
        () => options.subjects.filter((subject) => data.subject_ids.map(String).includes(String(subject.id))),
        [data.subject_ids, options.subjects],
    );
    const enrolledSubjects = enrollment?.subjects || [];

    const totalUnits = selectedSubjects.reduce((sum, subject) => sum + Number(subject.units || 0), 0).toFixed(2);

    const toggleSubject = (subjectId) => {
        const values = data.subject_ids.map(String);
        const id = String(subjectId);
        setData('subject_ids', values.includes(id) ? values.filter((value) => value !== id) : [...values, id]);
    };

    const submit = (event) => {
        event.preventDefault();
        if (edit) {
            patch(route('enrollment.update', enrollment.id));
            return;
        }
        post(route('enrollment.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">{edit ? 'Edit Enrollment' : 'New Enrollment'}</h2>
                    <p className="text-sm text-slate-500">Register a student to a term, section, and subject load.</p>
                </div>
            }
        >
            <Head title={edit ? 'Edit Enrollment' : 'New Enrollment'} />
            <form onSubmit={submit} className="mx-auto max-w-6xl space-y-5 px-4 py-8">
                {locked && (
                    <div className="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        This enrollment is cancelled and can no longer be edited.
                    </div>
                )}

                <section className="sw-panel p-5">
                    <h3 className="mb-4 text-base font-bold text-slate-900">Enrollment Details</h3>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <Field label="Enrollment No." error={errors.enrollment_no}>
                            <TextInput disabled={locked} value={data.enrollment_no} onChange={(event) => setData('enrollment_no', event.target.value)} className="w-full" />
                        </Field>
                        <Field label="Enrollment Date" error={errors.enrollment_date}>
                            <TextInput disabled={locked} type="date" value={data.enrollment_date} onChange={(event) => setData('enrollment_date', event.target.value)} className="w-full" />
                        </Field>
                        <SelectField label="Status" name="status" data={data} setData={setData} errors={errors} disabled={locked}>
                            <option>Enrolled</option>
                            <option>Draft</option>
                        </SelectField>
                        <SelectField label="Student" name="student_id" data={data} setData={setData} errors={errors} disabled={locked}>
                            <option value="">Select student</option>
                            {options.students.map((student) => (
                                <option key={student.id} value={student.id}>
                                    {student.student_no} - {student.last_name}, {student.first_name}
                                </option>
                            ))}
                        </SelectField>
                        <SelectField label="Term" name="term_id" data={data} setData={setData} errors={errors} disabled={locked}>
                            <option value="">Select term</option>
                            {options.terms.map((term) => <option key={term.id} value={term.id}>{term.label}</option>)}
                        </SelectField>
                        <SelectField label="Program" name="program_id" data={data} setData={setData} errors={errors} disabled={locked}>
                            <option value="">Select program</option>
                            {options.programs.map((program) => (
                                <option key={program.id} value={program.id}>{program.program_code} - {program.program_name}</option>
                            ))}
                        </SelectField>
                        <SelectField label="Section" name="section_id" data={data} setData={setData} errors={errors} disabled={locked}>
                            <option value="">Select section</option>
                            {filteredSections.map((section) => <option key={section.id} value={section.id}>{section.label}</option>)}
                        </SelectField>
                        <Field label="Year Level" error={errors.year_level}>
                            <TextInput disabled={locked} value={data.year_level} onChange={(event) => setData('year_level', event.target.value)} className="w-full" />
                        </Field>
                    </div>
                </section>

                <section className="sw-panel p-5">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 className="text-base font-bold text-slate-900">Subject Load</h3>
                            <p className="text-sm text-slate-500">Select all subjects to include in this enrollment.</p>
                        </div>
                        <div className="rounded-md bg-blue-50 px-3 py-2 text-sm font-bold text-blue-800">Total Units: {totalUnits}</div>
                    </div>
                    <InputError message={errors.subject_ids} className="mb-3" />
                    <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        {options.subjects.map((subject) => {
                            const checked = data.subject_ids.map(String).includes(String(subject.id));
                            return (
                                <label key={subject.id} className={`cursor-pointer rounded-md border p-3 text-sm transition ${checked ? 'border-blue-300 bg-blue-50' : 'border-slate-200 bg-white hover:bg-slate-50'}`}>
                                    <div className="flex items-start gap-3">
                                        <input disabled={locked} type="checkbox" checked={checked} onChange={() => toggleSubject(subject.id)} className="mt-1 rounded border-slate-300 text-blue-700 focus:ring-blue-600" />
                                        <div>
                                            <div className="font-bold text-slate-900">{subject.subject_code} - {subject.subject_name}</div>
                                            <div className="mt-1 text-xs text-slate-500">{subject.units} units · {subject.subject_type}</div>
                                        </div>
                                    </div>
                                </label>
                            );
                        })}
                        {options.subjects.length === 0 && (
                            <div className="rounded-md border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 md:col-span-2 xl:col-span-3">
                                No active subjects yet. Add subjects in Academic Setup first.
                            </div>
                        )}
                    </div>
                </section>

                {edit && (
                    <section className="sw-panel overflow-hidden">
                        <div className="border-b border-slate-100 p-4">
                            <h3 className="text-base font-bold text-slate-900">Class Schedule</h3>
                            <p className="mt-1 text-sm text-slate-500">Schedule details are pulled from the Scheduling module for this enrollment term, section, and subject load.</p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-sm">
                                <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-4 py-3">Code</th>
                                        <th className="px-4 py-3">Subject</th>
                                        <th className="px-4 py-3">Units</th>
                                        <th className="px-4 py-3">Day</th>
                                        <th className="px-4 py-3">Time</th>
                                        <th className="px-4 py-3">Room</th>
                                        <th className="px-4 py-3">Faculty</th>
                                        <th className="px-4 py-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {enrolledSubjects.map((subject) => {
                                        const schedule = subject.schedule?.[0] || {};
                                        return (
                                            <tr key={subject.id} className="border-t">
                                                <td className="px-4 py-3">{subject.subject_code}</td>
                                                <td className="px-4 py-3">{subject.subject_name}</td>
                                                <td className="px-4 py-3">{subject.units}</td>
                                                <td className="px-4 py-3">{schedule.day ?? '-'}</td>
                                                <td className="px-4 py-3">{schedule.time ?? '-'}</td>
                                                <td className="px-4 py-3">{schedule.room ?? '-'}</td>
                                                <td className="px-4 py-3">{schedule.faculty ?? '-'}</td>
                                                <td className="px-4 py-3">{subject.status}</td>
                                            </tr>
                                        );
                                    })}
                                    {enrolledSubjects.length === 0 && (
                                        <tr>
                                            <td colSpan="8" className="px-4 py-8 text-center text-slate-500">No enrolled subjects found.</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}

                <section className="sw-panel p-5">
                    <Field label="Remarks" error={errors.remarks}>
                        <textarea
                            disabled={locked}
                            value={data.remarks}
                            onChange={(event) => setData('remarks', event.target.value)}
                            className="min-h-24 w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-slate-100"
                        />
                    </Field>
                </section>

                <div className="flex justify-end gap-3">
                    <Link href={route('enrollment.index')}>
                        <SecondaryButton type="button">Back</SecondaryButton>
                    </Link>
                    {!locked && <PrimaryButton disabled={processing}>{processing ? 'Saving...' : 'Save Enrollment'}</PrimaryButton>}
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
