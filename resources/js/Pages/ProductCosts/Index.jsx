import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SortableHeader from '@/Components/SortableHeader';
import TextInput from '@/Components/TextInput';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/react';

const money = (value) =>
    Number(value ?? 0).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

export default function Index({ costs, products, filters }) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        product_id: filters.product_id ?? '',
        sort: filters.sort ?? 'effective_date',
        direction: filters.direction ?? 'desc',
    });

    const submit = (event) => {
        event.preventDefault();

        get(route('product-costs.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('product-costs.index'), {}, {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Cost History / Override
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Review automatic receiving cost updates and post manual cost corrections when needed.
                        </p>
                    </div>
                    <Link href={route('product-costs.create')}>
                        <PrimaryButton>Post Cost Override</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Cost History / Override" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-[1fr_280px_auto]"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                Search
                            </label>
                            <TextInput
                                value={data.search}
                                onChange={(event) => setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Product code or name"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                Product
                            </label>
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
                                        <SortableHeader routeName="product-costs.index" filters={filters} sort="product" currentSort={filters.sort} currentDirection={filters.direction}>Product</SortableHeader>
                                        <SortableHeader routeName="product-costs.index" filters={filters} sort="cost" currentSort={filters.sort} currentDirection={filters.direction} align="right">Posted Cost</SortableHeader>
                                        <SortableHeader routeName="product-costs.index" filters={filters} sort="current_cost" currentSort={filters.sort} currentDirection={filters.direction} align="right">Current Cost</SortableHeader>
                                        <SortableHeader routeName="product-costs.index" filters={filters} sort="effective_date" currentSort={filters.sort} currentDirection={filters.direction}>Effective Date</SortableHeader>
                                        <SortableHeader routeName="product-costs.index" filters={filters} sort="remarks" currentSort={filters.sort} currentDirection={filters.direction}>Remarks</SortableHeader>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {costs.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan="5"
                                                className="px-4 py-8 text-center text-sm text-gray-500"
                                            >
                                                No cost history records found.
                                            </td>
                                        </tr>
                                    )}

                                    {costs.data.map((cost) => (
                                        <tr key={cost.id}>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                <div className="font-medium text-gray-900">
                                                    {cost.product?.product_code}
                                                </div>
                                                <div className="text-xs text-gray-500">
                                                    {cost.product?.product_name}
                                                </div>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(cost.cost)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(cost.product?.current_cost)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">
                                                {formatDate(cost.effective_date)}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-600">
                                                {cost.remarks || '-'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationFooter paginator={costs} label="cost records" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
