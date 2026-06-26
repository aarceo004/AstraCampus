import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SortableHeader from '@/Components/SortableHeader';
import TextInput from '@/Components/TextInput';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, router, useForm } from '@inertiajs/react';

const quantity = (value) =>
    Number(value ?? 0).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

const money = (value) =>
    Number(value ?? 0).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

export default function Index({ movements, products, transactionTypes, filters }) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        product_id: filters.product_id ?? '',
        transaction_type: filters.transaction_type ?? '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        get(route('inventory-movements.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('inventory-movements.index'), {}, {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Inventory Movements
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Review the append-only movement ledger used as the stock source of truth.
                    </p>
                </div>
            }
        >
            <Head title="Inventory Movements" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm xl:grid-cols-[1fr_240px_190px_150px_150px_auto]"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Search</label>
                            <TextInput
                                value={data.search}
                                onChange={(event) => setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Reference, product, or remarks"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">Product</label>
                            <select
                                value={data.product_id}
                                onChange={(event) => setData('product_id', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {products.map((product) => (
                                    <option key={product.id} value={product.id}>
                                        {product.product_code} - {product.product_name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">Type</label>
                            <select
                                value={data.transaction_type}
                                onChange={(event) => setData('transaction_type', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {transactionTypes.map((type) => (
                                    <option key={type} value={type}>
                                        {type}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">Date From</label>
                            <TextInput
                                type="date"
                                value={data.date_from}
                                onChange={(event) => setData('date_from', event.target.value)}
                                className="mt-1 block w-full"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">Date To</label>
                            <TextInput
                                type="date"
                                value={data.date_to}
                                onChange={(event) => setData('date_to', event.target.value)}
                                className="mt-1 block w-full"
                            />
                        </div>

                        <div className="flex items-end gap-2">
                            <PrimaryButton disabled={processing}>Filter</PrimaryButton>
                            <SecondaryButton type="button" onClick={reset}>
                                Reset
                            </SecondaryButton>
                        </div>
                    </form>

                    <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="transaction_date" currentSort={filters.sort} currentDirection={filters.direction}>Date</SortableHeader>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="reference_no" currentSort={filters.sort} currentDirection={filters.direction}>Reference</SortableHeader>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="product" currentSort={filters.sort} currentDirection={filters.direction}>Product</SortableHeader>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="transaction_type" currentSort={filters.sort} currentDirection={filters.direction}>Type</SortableHeader>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="quantity_in" currentSort={filters.sort} currentDirection={filters.direction} align="right">In</SortableHeader>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="quantity_out" currentSort={filters.sort} currentDirection={filters.direction} align="right">Out</SortableHeader>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="unit_cost" currentSort={filters.sort} currentDirection={filters.direction} align="right">Unit Cost</SortableHeader>
                                        <SortableHeader routeName="inventory-movements.index" filters={filters} sort="remarks" currentSort={filters.sort} currentDirection={filters.direction}>Remarks</SortableHeader>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {movements.data.length === 0 && (
                                        <tr>
                                            <td colSpan="8" className="px-4 py-8 text-center text-sm text-gray-500">
                                                No inventory movements found.
                                            </td>
                                        </tr>
                                    )}

                                    {movements.data.map((movement) => (
                                        <tr key={movement.id}>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{formatDateTime(movement.transaction_date)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">{movement.reference_no}</td>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                <div className="font-medium text-gray-900">{movement.product?.product_code}</div>
                                                <div className="text-xs text-gray-500">{movement.product?.product_name}</div>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{movement.transaction_type}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-green-700">{quantity(movement.quantity_in)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-red-700">{quantity(movement.quantity_out)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">{money(movement.unit_cost)}</td>
                                            <td className="px-4 py-3 text-sm text-gray-600">{movement.remarks || '-'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationFooter paginator={movements} label="movements" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
