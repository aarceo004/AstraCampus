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

export default function Index({ adjustments, filters, statuses, types }) {
    const { errors = {} } = usePage().props;
    const [cancellingId, setCancellingId] = useState(null);
    const filterForm = useForm({
        search: filters.search ?? '',
        status: filters.status ?? '',
        type: filters.type ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });
    const cancelForm = useForm({
        cancellation_reason: '',
    });

    const submitFilter = (event) => {
        event.preventDefault();

        filterForm.get(route('inventory-adjustments.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('inventory-adjustments.index'), {}, {
            preserveScroll: true,
        });
    };

    const submitCancel = (event, adjustment) => {
        event.preventDefault();

        cancelForm.post(route('inventory-adjustments.cancel', adjustment.id), {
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
                            Inventory Adjustments
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Posted adjustments create stock movements and cancellations create reverse movements.
                        </p>
                    </div>
                    <Link href={route('inventory-adjustments.create')}>
                        <PrimaryButton>New Adjustment</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Inventory Adjustments" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submitFilter}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm xl:grid-cols-[1fr_150px_150px_150px_150px_auto]"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Search</label>
                            <TextInput
                                value={filterForm.data.search}
                                onChange={(event) => filterForm.setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Adjustment no, remarks, or reason"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Type</label>
                            <select
                                value={filterForm.data.type}
                                onChange={(event) => filterForm.setData('type', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {types.map((type) => (
                                    <option key={type} value={type}>
                                        {type}
                                    </option>
                                ))}
                            </select>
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
                                        <SortableHeader routeName="inventory-adjustments.index" filters={filters} sort="adjustment_no" currentSort={filters.sort} currentDirection={filters.direction}>Adjustment No</SortableHeader>
                                        <SortableHeader routeName="inventory-adjustments.index" filters={filters} sort="adjustment_date" currentSort={filters.sort} currentDirection={filters.direction}>Date</SortableHeader>
                                        <SortableHeader routeName="inventory-adjustments.index" filters={filters} sort="adjustment_type" currentSort={filters.sort} currentDirection={filters.direction}>Type</SortableHeader>
                                        <SortableHeader routeName="inventory-adjustments.index" filters={filters} sort="details_count" currentSort={filters.sort} currentDirection={filters.direction} align="right">Items</SortableHeader>
                                        <SortableHeader routeName="inventory-adjustments.index" filters={filters} sort="status" currentSort={filters.sort} currentDirection={filters.direction}>Status</SortableHeader>
                                        <SortableHeader routeName="inventory-adjustments.index" filters={filters} sort="remarks" currentSort={filters.sort} currentDirection={filters.direction}>Remarks</SortableHeader>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {adjustments.data.length === 0 && (
                                        <tr>
                                            <td colSpan="7" className="px-4 py-8 text-center text-sm text-gray-500">
                                                No inventory adjustments found.
                                            </td>
                                        </tr>
                                    )}

                                    {adjustments.data.map((adjustment) => (
                                        <tr key={adjustment.id} className="align-top">
                                            <td className="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">
                                                {adjustment.adjustment_no}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                                {formatDate(adjustment.adjustment_date)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                                {adjustment.adjustment_type}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {adjustment.details_count}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                <span
                                                    className={
                                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium ' +
                                                        (adjustment.status === 'Posted'
                                                            ? 'bg-green-50 text-green-700'
                                                            : 'bg-red-50 text-red-700')
                                                    }
                                                >
                                                    {adjustment.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-600">
                                                {adjustment.cancellation_reason || adjustment.remarks || '-'}
                                                {errors.cancellation_reason && cancellingId === adjustment.id && (
                                                    <InputError message={errors.cancellation_reason} className="mt-2" />
                                                )}
                                            </td>
                                            <td className="min-w-72 px-4 py-3 text-right text-sm">
                                                {cancellingId !== adjustment.id && (
                                                    <Link
                                                        href={route('inventory-adjustments.show', adjustment.id)}
                                                        className="mr-4 font-medium text-blue-700 hover:text-blue-900"
                                                    >
                                                        View
                                                    </Link>
                                                )}

                                                {adjustment.status === 'Posted' && cancellingId !== adjustment.id && (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setCancellingId(adjustment.id);
                                                            cancelForm.reset();
                                                        }}
                                                        className="font-medium text-red-600 hover:text-red-800"
                                                    >
                                                        Cancel
                                                    </button>
                                                )}

                                                {adjustment.status === 'Posted' && cancellingId === adjustment.id && (
                                                    <form
                                                        onSubmit={(event) => submitCancel(event, adjustment)}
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

                        <PaginationFooter paginator={adjustments} label="adjustments" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
