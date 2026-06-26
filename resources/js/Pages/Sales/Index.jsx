import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SortableHeader from '@/Components/SortableHeader';
import TextInput from '@/Components/TextInput';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ sales, filters, statuses }) {
    const { errors = {} } = usePage().props;
    const [voidingId, setVoidingId] = useState(null);
    const filterForm = useForm({
        search: filters.search ?? '',
        status: filters.status ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });
    const voidForm = useForm({
        void_reason: '',
    });

    const money = (value) => Number(value || 0).toFixed(2);

    const submitFilter = (event) => {
        event.preventDefault();

        filterForm.get(route('sales.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('sales.index'), {}, {
            preserveScroll: true,
        });
    };

    const submitVoid = (event, sale) => {
        event.preventDefault();

        voidForm.post(route('sales.void', sale.id), {
            preserveScroll: true,
            onSuccess: () => {
                setVoidingId(null);
                voidForm.reset();
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            POS Sales
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Posted sales reduce stock and voided sales create reverse inventory movements.
                        </p>
                    </div>
                    <Link href={route('sales.create')}>
                        <PrimaryButton>New Sale</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="POS Sales" />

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
                                placeholder="Transaction no or void reason"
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
                                        <SortableHeader routeName="sales.index" filters={filters} sort="transaction_no" currentSort={filters.sort} currentDirection={filters.direction}>Transaction No</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="transaction_date" currentSort={filters.sort} currentDirection={filters.direction}>Date</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="items_count" currentSort={filters.sort} currentDirection={filters.direction} align="right">Items</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="gross_amount" currentSort={filters.sort} currentDirection={filters.direction} align="right">Gross</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="discount_amount" currentSort={filters.sort} currentDirection={filters.direction} align="right">Discount</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="total_amount" currentSort={filters.sort} currentDirection={filters.direction} align="right">Net Total</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="amount_paid" currentSort={filters.sort} currentDirection={filters.direction} align="right">Paid</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="change_amount" currentSort={filters.sort} currentDirection={filters.direction} align="right">Change</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="status" currentSort={filters.sort} currentDirection={filters.direction}>Status</SortableHeader>
                                        <SortableHeader routeName="sales.index" filters={filters} sort="cashier_reason" currentSort={filters.sort} currentDirection={filters.direction}>Cashier / Reason</SortableHeader>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {sales.data.length === 0 && (
                                        <tr>
                                            <td colSpan="11" className="px-4 py-8 text-center text-sm text-gray-500">
                                                No sales transactions found.
                                            </td>
                                        </tr>
                                    )}

                                    {sales.data.map((sale) => (
                                        <tr key={sale.id} className="align-top">
                                            <td className="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">
                                                {sale.transaction_no}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                                {formatDateTime(sale.transaction_date)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {sale.items_count}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(sale.gross_amount || sale.total_amount)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-green-700">
                                                {Number(sale.discount_amount || 0) > 0 ? `-${money(sale.discount_amount)}` : '0.00'}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-medium text-gray-900">
                                                {money(sale.total_amount)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(sale.amount_paid)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(sale.change_amount)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                <span
                                                    className={
                                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium ' +
                                                        (sale.status === 'Posted'
                                                            ? 'bg-green-50 text-green-700'
                                                            : 'bg-red-50 text-red-700')
                                                    }
                                                >
                                                    {sale.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-600">
                                                {sale.void_reason || sale.cashier?.name || '-'}
                                                {errors.void_reason && voidingId === sale.id && (
                                                    <InputError message={errors.void_reason} className="mt-2" />
                                                )}
                                            </td>
                                            <td className="min-w-72 px-4 py-3 text-right text-sm">
                                                <Link
                                                    href={route('sales.receipt', sale.id)}
                                                    className="me-4 font-medium text-indigo-600 hover:text-indigo-800"
                                                >
                                                    Receipt
                                                </Link>

                                                {sale.status === 'Posted' && voidingId !== sale.id && (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setVoidingId(sale.id);
                                                            voidForm.reset();
                                                        }}
                                                        className="font-medium text-red-600 hover:text-red-800"
                                                    >
                                                        Void
                                                    </button>
                                                )}

                                                {sale.status === 'Posted' && voidingId === sale.id && (
                                                    <form
                                                        onSubmit={(event) => submitVoid(event, sale)}
                                                        className="flex flex-col gap-2"
                                                    >
                                                        <TextInput
                                                            value={voidForm.data.void_reason}
                                                            onChange={(event) => voidForm.setData('void_reason', event.target.value)}
                                                            className="block w-full text-left"
                                                            placeholder="Void reason"
                                                            maxLength="255"
                                                        />
                                                        <div className="flex justify-end gap-2">
                                                            <SecondaryButton
                                                                type="button"
                                                                onClick={() => {
                                                                    setVoidingId(null);
                                                                    voidForm.reset();
                                                                }}
                                                            >
                                                                Close
                                                            </SecondaryButton>
                                                            <PrimaryButton disabled={voidForm.processing}>Confirm</PrimaryButton>
                                                        </div>
                                                    </form>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationFooter paginator={sales} label="sales" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
