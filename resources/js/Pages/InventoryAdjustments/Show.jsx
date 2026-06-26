import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { formatDate, formatDateTime } from '@/utils/dateFormat';
import { Head, Link } from '@inertiajs/react';

const quantity = (value) => Number(value ?? 0).toFixed(2);
const money = (value) => Number(value ?? 0).toFixed(2);

const statusClass = (status) =>
    status === 'Posted'
        ? 'bg-green-50 text-green-700'
        : 'bg-red-50 text-red-700';

export default function Show({ adjustment }) {
    const totalCost = adjustment.details.reduce(
        (sum, detail) => sum + (Number(detail.quantity ?? 0) * Number(detail.unit_cost ?? 0)),
        0,
    );

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Adjustment Details
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Read-only view of posted adjustment lines and audit information.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link href={route('inventory-adjustments.print', adjustment.id)}>
                            <PrimaryButton>Print Document</PrimaryButton>
                        </Link>
                        <Link href={route('inventory-adjustments.index')}>
                            <SecondaryButton>Back to Adjustments</SecondaryButton>
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title={`Adjustment ${adjustment.adjustment_no}`} />

            <div className="py-8">
                <div className="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <section className="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                        <div className="grid gap-4 md:grid-cols-5">
                            <Info label="Adjustment No" value={adjustment.adjustment_no} strong />
                            <Info label="Date" value={formatDate(adjustment.adjustment_date)} />
                            <Info label="Type" value={adjustment.adjustment_type} />
                            <Info label="Items" value={adjustment.details.length} />
                            <div>
                                <div className="text-xs font-bold uppercase tracking-wide text-gray-500">Status</div>
                                <span className={`mt-1 inline-flex rounded-full px-2 py-1 text-xs font-medium ${statusClass(adjustment.status)}`}>
                                    {adjustment.status}
                                </span>
                            </div>
                        </div>
                        <div className="mt-5 grid gap-4 md:grid-cols-3">
                            <Info label="Created By" value={adjustment.created_by?.name || '-'} />
                            <Info label="Posted By" value={adjustment.posted_by?.name || '-'} />
                            <Info label="Posted At" value={formatDateTime(adjustment.posted_at)} />
                        </div>
                        <div className="mt-5 grid gap-4 md:grid-cols-2">
                            <Info label="Remarks" value={adjustment.remarks || '-'} />
                            <Info label="Cancellation Reason" value={adjustment.cancellation_reason || '-'} />
                        </div>
                    </section>

                    <section className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <h3 className="text-sm font-semibold uppercase text-gray-600">Items</h3>
                            <div className="text-sm font-semibold text-gray-900">Total Cost: {money(totalCost)}</div>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Product</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Quantity</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Unit Cost</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Line Cost</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {adjustment.details.map((detail) => (
                                        <tr key={detail.id}>
                                            <td className="px-4 py-3 text-sm">
                                                <div className="font-semibold text-gray-900">{detail.product?.product_code || '-'}</div>
                                                <div className="text-gray-500">{detail.product?.product_name || '-'}</div>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {quantity(detail.quantity)} {detail.product?.uom || ''}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">{money(detail.unit_cost)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-semibold text-gray-900">
                                                {money(Number(detail.quantity ?? 0) * Number(detail.unit_cost ?? 0))}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function Info({ label, value, strong = false }) {
    return (
        <div>
            <div className="text-xs font-bold uppercase tracking-wide text-gray-500">{label}</div>
            <div className={`mt-1 text-sm ${strong ? 'font-semibold text-gray-900' : 'text-gray-700'}`}>{value}</div>
        </div>
    );
}
