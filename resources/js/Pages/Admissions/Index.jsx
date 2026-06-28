import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

const statusClass = {
    Pending: 'bg-amber-50 text-amber-700 ring-amber-200',
    'For Review': 'bg-blue-50 text-blue-700 ring-blue-200',
    Accepted: 'bg-green-50 text-green-700 ring-green-200',
    Rejected: 'bg-red-50 text-red-700 ring-red-200',
};

export default function Index({ applicants, filters }) {
    const { data, setData, get } = useForm({
        search: filters.search || '',
        status: filters.status || '',
    });

    const search = (event) => {
        event.preventDefault();
        get(route('admissions.index'), { preserveState: true });
    };

    const accept = (applicant) => {
        if (confirm(`Accept ${applicant.last_name}, ${applicant.first_name} and convert to student?`)) {
            router.post(route('admissions.accept', applicant.id), {}, { preserveScroll: true });
        }
    };

    const reject = (applicant) => {
        const remarks = prompt(`Reason for rejecting ${applicant.last_name}, ${applicant.first_name}?`, applicant.remarks || '');
        if (remarks !== null) {
            router.post(route('admissions.reject', applicant.id), { remarks }, { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-semibold">Admissions</h2>
                        <p className="text-sm text-slate-500">Applicant-stage records before conversion to official student master files.</p>
                    </div>
                    <Link href={route('admissions.create')}>
                        <PrimaryButton>New Applicant</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Admissions" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 py-8">
                <form onSubmit={search} className="sw-panel grid gap-3 p-4 md:grid-cols-[1fr_180px_auto]">
                    <TextInput
                        value={data.search}
                        onChange={(event) => setData('search', event.target.value)}
                        placeholder="Application no., name, or email"
                        className="w-full"
                    />
                    <select
                        value={data.status}
                        onChange={(event) => setData('status', event.target.value)}
                        className="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="">All statuses</option>
                        {['Pending', 'For Review', 'Accepted', 'Rejected'].map((status) => <option key={status}>{status}</option>)}
                    </select>
                    <PrimaryButton>Search</PrimaryButton>
                </form>

                <div className="sw-panel overflow-x-auto">
                    <table className="min-w-full">
                        <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th className="p-3">Applicant</th>
                                <th className="p-3">Application No.</th>
                                <th className="p-3">Program</th>
                                <th className="p-3">Requirements</th>
                                <th className="p-3">Status</th>
                                <th className="p-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {applicants.data.map((applicant) => (
                                <tr key={applicant.id} className="border-t">
                                    <td className="p-3">
                                        <div className="flex items-center gap-3">
                                            {applicant.photo_url ? (
                                                <img src={applicant.photo_url} className="h-11 w-11 rounded-lg object-cover" alt="" />
                                            ) : (
                                                <div className="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 font-bold text-blue-700">
                                                    {applicant.first_name?.[0]}{applicant.last_name?.[0]}
                                                </div>
                                            )}
                                            <div>
                                                <div className="font-semibold">{applicant.last_name}, {applicant.first_name}</div>
                                                <div className="text-xs text-slate-500">{applicant.contact_no || applicant.email || 'No contact yet'}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="p-3 text-sm">{applicant.application_no}</td>
                                    <td className="p-3 text-sm">{applicant.program ? `${applicant.program.program_code} - ${applicant.program.program_name}` : '-'}</td>
                                    <td className="p-3 text-sm">{applicant.documents_count} file{applicant.documents_count === 1 ? '' : 's'}</td>
                                    <td className="p-3 text-sm">
                                        <span className={`rounded-full px-2.5 py-1 text-xs font-bold ring-1 ${statusClass[applicant.status] || 'bg-slate-50 text-slate-700 ring-slate-200'}`}>
                                            {applicant.status}
                                        </span>
                                    </td>
                                    <td className="p-3 text-right text-sm">
                                        {applicant.converted_student_id ? (
                                            <Link className="font-bold text-blue-700" href={route('students.edit', applicant.converted_student_id)}>
                                                Student {applicant.converted_student_no}
                                            </Link>
                                        ) : (
                                            <div className="flex justify-end gap-3">
                                                <Link className="font-bold text-blue-700" href={route('admissions.edit', applicant.id)}>Edit</Link>
                                                <button onClick={() => accept(applicant)} className="font-bold text-green-700" type="button">Accept</button>
                                                <button onClick={() => reject(applicant)} className="font-bold text-red-600" type="button">Reject</button>
                                            </div>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {applicants.data.length === 0 && (
                                <tr>
                                    <td colSpan="6" className="p-8 text-center text-slate-500">No applicant records found.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {applicants.links?.length > 3 && (
                    <div className="flex flex-wrap gap-2">
                        {applicants.links.map((link, index) => (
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
