import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SortableHeader from '@/Components/SortableHeader';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ receivings, filters, statuses }) {
    const { errors = {} } = usePage().props;
    const [cancellingId, setCancellingId] = useState(null);
    const filterForm = useForm({
        search: filters.search ?? '',
        status: filters.status ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });
    const cancelForm = useForm({
        cancellation_reason: '',
    });

    const submitFilter = (event) => {
        event.preventDefault();

        filterForm.get(route('receiving.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('receiving.index'), {}, {
            preserveScroll: true,
        });
    };

    const submitCancel = (event, receiving) => {
        event.preventDefault();

        cancelForm.post(route('receiving.cancel', receiving.id), {
            preserveScroll: true,
            onSuccess: () => {
                setCancellingId(null);
                cancelForm.reset();
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Purchase Receiving
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Posted receiving creates inventory-in movements and updates product current cost.
                        </p>
                    </div>
                    <Link href={route('receiving.create')}>
                        <PrimaryButton>New Receiving</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Purchase Receiving" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submitFilter}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm lg:grid-cols-[1fr_160px_160px_160px_auto]"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Search</label>
                            <TextInput
                                value={filterForm.data.search}
                                onChange={(event) => filterForm.setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Receiving no, supplier, or remarks"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Status</label>
                            <select
                                value={filterForm.data.status}
                                onChange={(event) => filterForm.setData('status', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {statuses.map((status) => (
                                    <option key={status} value={status}>
                                        {status}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Date From</label>
                            <TextInput
                                type="date"
                                value={filterForm.data.date_from}
                                onChange={(event) => filterForm.setData('date_from', event.target.value)}
                                className="mt-1 block w-full"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Date To</label>
                            <TextInput
                                type="date"
                                value={filterForm.data.date_to}
                                onChange={(event) => filterForm.setData('date_to', event.target.value)}
                                className="mt-1 block w-full"
                            />
                        </div>
                        <div className="flex items-end gap-2">
                            <PrimaryButton disabled={filterForm.processing}>Filter</PrimaryButton>
                            <SecondaryButton type="button" onClick={reset}>Reset</SecondaryButton>
                        </div>
                    </form>

                    <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <SortableHeader routeName="receiving.index" filters={filters} sort="receiving_no" currentSort={filters.sort} currentDirection={filters.direction}>Receiving No</SortableHeader>
                                        <SortableHeader routeName="receiving.index" filters={filters} sort="receiving_date" currentSort={filters.sort} currentDirection={filters.direction}>Date</SortableHeader>
                                        <SortableHeader routeName="receiving.index" filters={filters} sort="supplier_name" currentSort={filters.sort} currentDirection={filters.direction}>Supplier</SortableHeader>
                                        <SortableHeader routeName="receiving.index" filters={filters} sort="details_count" currentSort={filters.sort} currentDirection={filters.direction} align="right">Items</SortableHeader>
                                        <SortableHeader routeName="receiving.index" filters={filters} sort="status" currentSort={filters.sort} currentDirection={filters.direction}>Status</SortableHeader>
                                        <SortableHeader routeName="receiving.index" filters={filters} sort="remarks" currentSort={filters.sort} currentDirection={filters.direction}>Remarks</SortableHeader>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {receivings.data.length === 0 && (
                                        <tr>
                                            <td colSpan="7" className="px-4 py-8 text-center text-sm text-gray-500">
                                                No receiving records found.
                                            </td>
                                        </tr>
                                    )}

                                    {receivings.data.map((receiving) => (
                                        <tr key={receiving.id} className="align-top">
                                            <td className="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">
                                                {receiving.receiving_no}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                                {formatDate(receiving.receiving_date)}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                {receiving.supplier_name || '-'}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {receiving.details_count}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                <span
                                                    className={
                                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium ' +
                                                        (receiving.status === 'Posted'
                                                            ? 'bg-green-50 text-green-700'
                                                            : 'bg-red-50 text-red-700')
                                                    }
                                                >
                                                    {receiving.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-600">
                                                {receiving.cancellation_reason || receiving.remarks || '-'}
                                                {errors.cancellation_reason && cancellingId === receiving.id && (
                                                    <InputError message={errors.cancellation_reason} className="mt-2" />
                                                )}
                                            </td>
                                            <td className="min-w-72 px-4 py-3 text-right text-sm">
                                                {cancellingId !== receiving.id && (
                                                    <Link
                                                        href={route('receiving.show', receiving.id)}
                                                        className="mr-4 font-medium text-blue-700 hover:text-blue-900"
                                                    >
                                                        View
                                                    </Link>
                                                )}

                                                {receiving.status === 'Posted' && cancellingId !== receiving.id && (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setCancellingId(receiving.id);
                                                            cancelForm.reset();
                                                        }}
                                                        className="font-medium text-red-600 hover:text-red-800"
                                                    >
                                                        Cancel
                                                    </button>
                                                )}

                                                {receiving.status === 'Posted' && cancellingId === receiving.id && (
                                                    <form
                                                        onSubmit={(event) => submitCancel(event, receiving)}
                                                        className="flex flex-col gap-2"
                                                    >
                                                        <TextInput
                                                            value={cancelForm.data.cancellation_reason}
                                                            onChange={(event) => cancelForm.setData('cancellation_reason', event.target.value)}
                                                            className="block w-full text-left"
                                                            placeholder="Cancellation reason"
                                                            maxLength="255"
                                                        />
                                                        <div className="flex justify-end gap-2">
                                                            <SecondaryButton
                                                                type="button"
                                                                onClick={() => {
                                                                    setCancellingId(null);
                                                                    cancelForm.reset();
                                                                }}
                                                            >
                                                                Close
                                                            </SecondaryButton>
                                                            <PrimaryButton disabled={cancelForm.processing}>Confirm</PrimaryButton>
                                                        </div>
                                                    </form>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationFooter paginator={receivings} label="receiving records" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
