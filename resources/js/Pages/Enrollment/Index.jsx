import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

const statusClass = {
    Draft: 'bg-slate-50 text-slate-700 ring-slate-200',
    Enrolled: 'bg-green-50 text-green-700 ring-green-200',
    Cancelled: 'bg-red-50 text-red-700 ring-red-200',
};

export default function Index({ enrollments, filters }) {
    const { data, setData, get } = useForm({
        search: filters.search || '',
        status: filters.status || '',
    });

    const search = (event) => {
        event.preventDefault();
        get(route('enrollment.index'), { preserveState: true });
    };

    const cancel = (enrollment) => {
        const remarks = prompt(`Reason for cancelling ${enrollment.enrollment_no}?`, enrollment.remarks || '');
        if (remarks !== null) {
            router.post(route('enrollment.cancel', enrollment.id), { remarks }, { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-semibold">Enrollment</h2>
                        <p className="text-sm text-slate-500">Term registration, section assignment, and subject load.</p>
                    </div>
                    <Link href={route('enrollment.create')}>
                        <PrimaryButton>New Enrollment</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Enrollment" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 py-8">
                <form onSubmit={search} className="sw-panel grid gap-3 p-4 md:grid-cols-[1fr_180px_auto]">
                    <TextInput
                        value={data.search}
                        onChange={(event) => setData('search', event.target.value)}
                        placeholder="Enrollment no., student no., or name"
                        className="w-full"
                    />
                    <select
                        value={data.status}
                        onChange={(event) => setData('status', event.target.value)}
                        className="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="">All statuses</option>
                        {['Draft', 'Enrolled', 'Cancelled'].map((status) => <option key={status}>{status}</option>)}
                    </select>
                    <PrimaryButton>Search</PrimaryButton>
                </form>

                <div className="sw-panel overflow-x-auto">
                    <table className="min-w-full">
                        <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th className="p-3">Enrollment</th>
                                <th className="p-3">Student</th>
                                <th className="p-3">Term</th>
                                <th className="p-3">Program / Section</th>
                                <th className="p-3">Units</th>
                                <th className="p-3">Status</th>
                                <th className="p-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {enrollments.data.map((enrollment) => (
                                <tr key={enrollment.id} className="border-t">
                                    <td className="p-3">
                                        <div className="font-semibold">{enrollment.enrollment_no}</div>
                                        <div className="text-xs text-slate-500">{enrollment.enrollment_date}</div>
                                    </td>
                                    <td className="p-3 text-sm">
                                        <div className="font-semibold">{enrollment.student?.name || '-'}</div>
                                        <div className="text-xs text-slate-500">{enrollment.student?.student_no || ''}</div>
                                    </td>
                                    <td className="p-3 text-sm">{enrollment.term?.label || '-'}</td>
                                    <td className="p-3 text-sm">
                                        <div>{enrollment.program?.label || '-'}</div>
                                        <div className="text-xs text-slate-500">{enrollment.section?.label || 'No section'}</div>
                                    </td>
                                    <td className="p-3 text-sm">{enrollment.total_units}</td>
                                    <td className="p-3 text-sm">
                                        <span className={`rounded-full px-2.5 py-1 text-xs font-bold ring-1 ${statusClass[enrollment.status] || statusClass.Draft}`}>
                                            {enrollment.status}
                                        </span>
                                    </td>
                                    <td className="p-3 text-right text-sm">
                                        <div className="flex justify-end gap-3">
                                            <Link className="font-bold text-blue-700" href={route('enrollment.edit', enrollment.id)}>Edit</Link>
                                            {enrollment.status !== 'Cancelled' && (
                                                <button type="button" onClick={() => cancel(enrollment)} className="font-bold text-red-600">Cancel</button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {enrollments.data.length === 0 && (
                                <tr>
                                    <td colSpan="7" className="p-8 text-center text-slate-500">No enrollment records found.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {enrollments.links?.length > 3 && (
                    <div className="flex flex-wrap gap-2">
                        {enrollments.links.map((link, index) => (
                            <button
                                key={index}
                                disabled={!link.url}
                                onClick={() => link.url && router.visit(link.url)}
                                className={`rounded-md border px-3 py-1 text-sm ${link.active ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-200 bg-white text-slate-700'} disabled:opacity-40`}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
