import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

const statusClass = {
    Unpaid: 'bg-amber-50 text-amber-700 ring-amber-200',
    Partial: 'bg-blue-50 text-blue-700 ring-blue-200',
    Paid: 'bg-green-50 text-green-700 ring-green-200',
    Void: 'bg-red-50 text-red-700 ring-red-200',
};

const money = (value) => Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export default function Index({ billings, filters }) {
    const { data, setData, get } = useForm({
        search: filters.search || '',
        status: filters.status || '',
    });

    const search = (event) => {
        event.preventDefault();
        get(route('billing.index'), { preserveState: true });
    };

    const voidBilling = (billing) => {
        const remarks = prompt(`Reason for voiding ${billing.billing_no}?`, billing.remarks || '');
        if (remarks !== null) {
            router.post(route('billing.void', billing.id), { remarks }, { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-semibold">Billing & Payments</h2>
                        <p className="text-sm text-slate-500">Assessment records, balances, and payment posting.</p>
                    </div>
                    <Link href={route('billing.create')}>
                        <PrimaryButton>New Assessment</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Billing" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 py-8">
                <form onSubmit={search} className="sw-panel grid gap-3 p-4 md:grid-cols-[1fr_180px_auto]">
                    <TextInput
                        value={data.search}
                        onChange={(event) => setData('search', event.target.value)}
                        placeholder="Billing no., student no., or name"
                        className="w-full"
                    />
                    <select
                        value={data.status}
                        onChange={(event) => setData('status', event.target.value)}
                        className="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="">All statuses</option>
                        {['Unpaid', 'Partial', 'Paid', 'Void'].map((status) => <option key={status}>{status}</option>)}
                    </select>
                    <PrimaryButton>Search</PrimaryButton>
                </form>

                <div className="sw-panel overflow-x-auto">
                    <table className="min-w-full">
                        <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                <th className="p-3">Billing</th>
                                <th className="p-3">Student</th>
                                <th className="p-3">Enrollment</th>
                                <th className="p-3 text-right">Assessment</th>
                                <th className="p-3 text-right">Paid</th>
                                <th className="p-3 text-right">Balance</th>
                                <th className="p-3">Status</th>
                                <th className="p-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {billings.data.map((billing) => (
                                <tr key={billing.id} className="border-t">
                                    <td className="p-3">
                                        <div className="font-semibold">{billing.billing_no}</div>
                                        <div className="text-xs text-slate-500">{billing.billing_date}</div>
                                    </td>
                                    <td className="p-3 text-sm">
                                        <div className="font-semibold">{billing.student?.name || '-'}</div>
                                        <div className="text-xs text-slate-500">{billing.student?.student_no || ''}</div>
                                    </td>
                                    <td className="p-3 text-sm">
                                        <div>{billing.enrollment?.enrollment_no || '-'}</div>
                                        <div className="text-xs text-slate-500">{billing.enrollment?.term || ''}</div>
                                    </td>
                                    <td className="p-3 text-right text-sm">{money(billing.total_amount)}</td>
                                    <td className="p-3 text-right text-sm">{money(billing.paid_amount)}</td>
                                    <td className="p-3 text-right text-sm font-bold">{money(billing.balance_amount)}</td>
                                    <td className="p-3 text-sm">
                                        <span className={`rounded-full px-2.5 py-1 text-xs font-bold ring-1 ${statusClass[billing.status] || statusClass.Unpaid}`}>
                                            {billing.status}
                                        </span>
                                    </td>
                                    <td className="p-3 text-right text-sm">
                                        <div className="flex justify-end gap-3">
                                            <Link className="font-bold text-blue-700" href={route('billing.edit', billing.id)}>Open</Link>
                                            {billing.status !== 'Void' && (
                                                <button type="button" onClick={() => voidBilling(billing)} className="font-bold text-red-600">Void</button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {billings.data.length === 0 && (
                                <tr>
                                    <td colSpan="8" className="p-8 text-center text-slate-500">No billing records found.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                {billings.links?.length > 3 && (
                    <div className="flex flex-wrap gap-2">
                        {billings.links.map((link, index) => (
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
