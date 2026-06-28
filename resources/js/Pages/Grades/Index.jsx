import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useMemo } from 'react';

const remarks = ['Passed', 'Failed', 'Incomplete', 'Dropped'];
const remarkClass = {
    Passed: 'border-green-200 bg-green-50 text-green-700',
    Failed: 'border-red-200 bg-red-50 text-red-700',
    Incomplete: 'border-amber-200 bg-amber-50 text-amber-700',
    Dropped: 'border-slate-200 bg-slate-50 text-slate-700',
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

function autoRemark(grade) {
    if (grade === '' || grade === null || grade === undefined) return 'Incomplete';
    return Number(grade) >= 75 ? 'Passed' : 'Failed';
}

export default function Index({ filters, sheet, students, options }) {
    const filterForm = useForm({
        term_id: filters.term_id || '',
        section_id: filters.section_id || '',
        subject_id: filters.subject_id || '',
        grading_period_id: filters.grading_period_id || '',
    });

    const { data, setData, post, processing, errors } = useForm({
        term_id: filters.term_id || '',
        section_id: filters.section_id || '',
        subject_id: filters.subject_id || '',
        grading_period_id: filters.grading_period_id || '',
        status: sheet?.status || 'Draft',
        remarks: sheet?.remarks || '',
        students: students || [],
    });

    const periodOptions = useMemo(() => {
        if (!filterForm.data.term_id) return options.gradingPeriods;
        return options.gradingPeriods.filter((period) => String(period.term_id) === String(filterForm.data.term_id));
    }, [filterForm.data.term_id, options.gradingPeriods]);

    const summary = useMemo(() => remarks.reduce((counts, remark) => ({
        ...counts,
        [remark]: data.students.filter((student) => student.remarks === remark).length,
    }), {}), [data.students]);

    const loadRoster = (event) => {
        event.preventDefault();
        filterForm.get(route('grades.index'), { preserveState: false });
    };

    const setStudent = (index, key, value) => {
        const rows = [...data.students];
        rows[index] = { ...rows[index], [key]: value };

        if (key === 'grade') {
            rows[index].remarks = autoRemark(value);
        }

        setData('students', rows);
    };

    const save = (event) => {
        event.preventDefault();
        post(route('grades.store'), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">Grades</h2>
                    <p className="text-sm text-slate-500">Grade entry and submission by grading period.</p>
                </div>
            }
        >
            <Head title="Grades" />
            <div className="mx-auto max-w-7xl space-y-5 px-4 py-8">
                <form onSubmit={loadRoster} className="sw-panel p-5">
                    <div className="mb-4">
                        <h3 className="text-base font-bold text-slate-900">Grade Sheet Selection</h3>
                        <p className="text-sm text-slate-500">Choose a class and grading period to load enrolled students.</p>
                    </div>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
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
                        <Field label="Grading Period">
                            <select value={filterForm.data.grading_period_id} onChange={(event) => filterForm.setData('grading_period_id', event.target.value)} className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Select period</option>
                                {periodOptions.map((period) => <option key={period.id} value={period.id}>{period.label}</option>)}
                            </select>
                        </Field>
                    </div>
                    <div className="mt-5 flex justify-end">
                        <PrimaryButton disabled={filterForm.processing}>Load Grade Sheet</PrimaryButton>
                    </div>
                </form>

                <form onSubmit={save} className="space-y-5">
                    <section className="sw-panel p-5">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 className="text-base font-bold text-slate-900">Grade Entry</h3>
                                <p className="text-sm text-slate-500">{sheet ? 'Existing grade sheet loaded.' : 'New grade sheet for the selected class context.'}</p>
                            </div>
                            <div className="flex gap-2">
                                <select value={data.status} onChange={(event) => setData('status', event.target.value)} className="rounded-md border-slate-300 text-sm font-bold">
                                    <option>Draft</option>
                                    <option>Submitted</option>
                                </select>
                            </div>
                        </div>

                        <InputError message={errors.students} className="mt-3" />
                        <div className="mt-4 grid gap-3 md:grid-cols-4">
                            {remarks.map((remark) => (
                                <div key={remark} className={`rounded-md border p-3 text-sm ${remarkClass[remark]}`}>
                                    <div className="text-xs font-bold uppercase">{remark}</div>
                                    <div className="text-2xl font-black">{summary[remark] || 0}</div>
                                </div>
                            ))}
                        </div>

                        <div className="mt-5">
                            <Field label="Sheet Remarks" error={errors.remarks}>
                                <TextInput value={data.remarks} onChange={(event) => setData('remarks', event.target.value)} className="w-full" />
                            </Field>
                        </div>
                    </section>

                    <section className="sw-panel overflow-x-auto">
                        <table className="min-w-full">
                            <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="p-3">Student</th>
                                    <th className="p-3">Grade</th>
                                    <th className="p-3">Remarks</th>
                                    <th className="p-3">Notes</th>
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
                                            <TextInput type="number" min="0" max="100" step="0.01" value={student.grade || ''} onChange={(event) => setStudent(index, 'grade', event.target.value)} className="w-28 text-right" />
                                        </td>
                                        <td className="p-3">
                                            <select value={student.remarks} onChange={(event) => setStudent(index, 'remarks', event.target.value)} className={`rounded-md border text-sm font-bold ${remarkClass[student.remarks] || ''}`}>
                                                {remarks.map((remark) => <option key={remark}>{remark}</option>)}
                                            </select>
                                        </td>
                                        <td className="p-3">
                                            <TextInput value={student.notes || ''} onChange={(event) => setStudent(index, 'notes', event.target.value)} className="w-full" />
                                        </td>
                                    </tr>
                                ))}
                                {data.students.length === 0 && (
                                    <tr>
                                        <td colSpan="4" className="p-8 text-center text-slate-500">
                                            Select term, section, subject, and grading period, then load grade sheet. Students must be enrolled in the selected subject.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </section>

                    <div className="flex justify-end gap-3">
                        <SecondaryButton type="button" onClick={() => router.visit(route('dashboard'))}>Back</SecondaryButton>
                        <PrimaryButton disabled={processing || data.students.length === 0}>{processing ? 'Saving...' : 'Save Grades'}</PrimaryButton>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
