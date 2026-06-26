import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import ReportTabs from './Partials/ReportTabs';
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

export default function InventoryBalance({ balances, summary, categories, statuses, filters }) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        category_id: filters.category_id ?? '',
        status: filters.status ?? 'Active',
    });

    const submit = (event) => {
        event.preventDefault();

        get(route('reports.inventory-balance'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('reports.inventory-balance'), {}, {
            preserveScroll: true,
        });
    };

    const rows = balances.data ?? balances;
    const totals = {
        stock: summary?.total_stock ?? 0,
        value: summary?.total_value ?? 0,
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Reports
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Preview, print, and export reports for inventory and sales.
                    </p>
                </div>
            }
        >
            <Head title="Inventory Balance Report" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <ReportTabs />

                    <form
                        onSubmit={submit}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm lg:grid-cols-[1fr_240px_160px_auto]"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Search</label>
                            <TextInput
                                value={data.search}
                                onChange={(event) => setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Code, barcode, or product"
                            />
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700">Category</label>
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
                            <label className="block text-sm font-medium text-gray-700">Status</label>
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
                            <PrimaryButton disabled={processing}>Preview</PrimaryButton>
                            <SecondaryButton type="button" onClick={reset}>Reset</SecondaryButton>
                            <a
                                href={route('reports.inventory-balance.print', data)}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition duration-150 ease-in-out hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Print
                            </a>
                            <a
                                href={route('reports.inventory-balance.excel', data)}
                                className="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-emerald-800 shadow-sm transition duration-150 ease-in-out hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                            >
                                Excel
                            </a>
                            <a
                                href={route('reports.inventory-balance.pdf', data)}
                                className="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-red-800 shadow-sm transition duration-150 ease-in-out hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                            >
                                PDF
                            </a>
                        </div>
                    </form>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                            <div className="text-sm text-gray-500">Total Current Stock</div>
                            <div className="mt-1 text-2xl font-semibold text-gray-900">{quantity(totals.stock)}</div>
                        </div>
                        <div className="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                            <div className="text-sm text-gray-500">Total Stock Value</div>
                            <div className="mt-1 text-2xl font-semibold text-gray-900">{money(totals.value)}</div>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Product</th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Category</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total In</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total Out</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Current Stock</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Current Cost</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Stock Value</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {rows.length === 0 && (
                                        <tr>
                                            <td colSpan="7" className="px-4 py-8 text-center text-sm text-gray-500">
                                                No inventory balance rows found.
                                            </td>
                                        </tr>
                                    )}

                                    {rows.map((product) => (
                                        <tr key={product.id}>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                <div className="font-medium text-gray-900">{product.product_code}</div>
                                                <div className="text-xs text-gray-500">{product.product_name}</div>
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-600">{product.category?.category_code || '-'}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-green-700">{quantity(product.total_in)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-red-700">{quantity(product.total_out)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-medium text-gray-900">{quantity(product.current_stock)} {product.uom}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">{money(product.current_cost)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">
                                                {money(Number(product.current_stock ?? 0) * Number(product.current_cost ?? 0))}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        {balances.data && (
                            <PaginationFooter paginator={balances} label="inventory rows" />
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
