import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, router, useForm } from '@inertiajs/react';

const money = (value) =>
    Number(value ?? 0).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

export default function Index({ products, categories, filters, statuses }) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        category_id: filters.category_id ?? '',
        status: filters.status ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        get(route('products.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('products.index'), {}, {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Products
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Maintain product master data for receiving, inventory, and POS.
                        </p>
                    </div>
                    <Link href={route('products.create')}>
                        <PrimaryButton>Add Product</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Products" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm lg:grid-cols-[1fr_220px_160px_auto]"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                Search
                            </label>
                            <TextInput
                                value={data.search}
                                onChange={(event) => setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Code, barcode, or name"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                Category
                            </label>
                            <select
                                value={data.category_id}
                                onChange={(event) => setData('category_id', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {categories.map((category) => (
                                    <option key={category.id} value={category.id}>
                                        {category.category_code} - {category.category_name}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">
                                Status
                            </label>
                            <select
                                value={data.status}
                                onChange={(event) => setData('status', event.target.value)}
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
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Code
                                        </th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Product
                                        </th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Category
                                        </th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                                            Price
                                        </th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                                            Cost
                                        </th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Status
                                        </th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {products.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan="7"
                                                className="px-4 py-8 text-center text-sm text-gray-500"
                                            >
                                                No products found.
                                            </td>
                                        </tr>
                                    )}

                                    {products.data.map((product) => (
                                        <tr key={product.id}>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">
                                                {product.product_code}
                                                {product.barcode && (
                                                    <div className="text-xs font-normal text-gray-500">
                                                        {product.barcode}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                {product.product_name}
                                                <div className="text-xs text-gray-500">
                                                    UOM: {product.uom}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-600">
                                                {product.category?.category_code || '-'}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(product.selling_price)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(product.current_cost)}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                <span
                                                    className={
                                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium ' +
                                                        (product.status === 'Active'
                                                            ? 'bg-green-50 text-green-700'
                                                            : 'bg-gray-100 text-gray-600')
                                                    }
                                                >
                                                    {product.status}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm">
                                                <Link
                                                    href={route('products.edit', product.id)}
                                                    className="font-medium text-indigo-600 hover:text-indigo-800"
                                                >
                                                    Edit
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationFooter paginator={products} label="products" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
