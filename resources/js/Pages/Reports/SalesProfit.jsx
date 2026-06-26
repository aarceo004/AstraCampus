import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import ReportTabs from './Partials/ReportTabs';
import { Head, router, useForm } from '@inertiajs/react';

const quantity = (value) => Number(value ?? 0).toFixed(2);
const money = (value) => Number(value ?? 0).toFixed(2);

export default function SalesProfit({ rows, summary, filters, statuses }) {
    const { data, setData, get, processing } = useForm({
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
        search: filters.search ?? '',
        status: filters.status ?? 'Posted',
    });

    const submit = (event) => {
        event.preventDefault();

        get(route('reports.sales-profit'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('reports.sales-profit'), {}, {
            preserveScroll: true,
        });
    };

    const totals = {
        quantity: summary?.total_quantity ?? 0,
        sales: summary?.total_sales ?? 0,
        cost: summary?.total_cost ?? 0,
        profit: summary?.total_profit ?? 0,
        profitPercent: summary?.profit_percentage ?? 0,
    };
    const reportRows = rows.data ?? rows;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Reports</h2>
                    <p className="mt-1 text-sm text-gray-500">Preview, print, and export reports for inventory and sales.</p>
                </div>
            }
        >
            <Head title="Sales Profit Report" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <ReportTabs />

                    <form
                        onSubmit={submit}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm lg:grid-cols-[160px_160px_1fr_160px_auto]"
                    >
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
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Search</label>
                            <TextInput
                                value={data.search}
                                onChange={(event) => setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Code or product"
                            />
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
                                href={route('reports.sales-profit.print', data)}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition duration-150 ease-in-out hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Print
                            </a>
                            <a
                                href={route('reports.sales-profit.excel', data)}
                                className="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-emerald-800 shadow-sm transition duration-150 ease-in-out hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                            >
                                Excel
                            </a>
                            <a
                                href={route('reports.sales-profit.pdf', data)}
                                className="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-red-800 shadow-sm transition duration-150 ease-in-out hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                            >
                                PDF
                            </a>
                        </div>
                    </form>

                    <div className="grid gap-4 md:grid-cols-4">
                        <div className="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                            <div className="text-sm text-gray-500">Total Sales</div>
                            <div className="mt-1 text-2xl font-semibold text-gray-900">{money(totals.sales)}</div>
                        </div>
                        <div className="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                            <div className="text-sm text-gray-500">Total Cost</div>
                            <div className="mt-1 text-2xl font-semibold text-gray-900">{money(totals.cost)}</div>
                        </div>
                        <div className="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                            <div className="text-sm text-gray-500">Total Profit</div>
                            <div className="mt-1 text-2xl font-semibold text-gray-900">{money(totals.profit)}</div>
                        </div>
                        <div className="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                            <div className="text-sm text-gray-500">Profit %</div>
                            <div className="mt-1 text-2xl font-semibold text-gray-900">{money(totals.profitPercent)}%</div>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Product</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Quantity</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Sales</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Cost</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Profit</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Profit %</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {reportRows.length === 0 && (
                                        <tr>
                                            <td colSpan="6" className="px-4 py-8 text-center text-sm text-gray-500">
                                                No sales profit rows found.
                                            </td>
                                        </tr>
                                    )}

                                    {reportRows.map((row) => (
                                        <tr key={row.product_id}>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                <div className="font-medium text-gray-900">{row.product_code}</div>
                                                <div className="text-xs text-gray-500">{row.product_name}</div>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">{quantity(row.total_quantity)} {row.uom}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">{money(row.sales_amount)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">{money(row.cost_amount)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-medium text-gray-900">{money(row.profit_amount)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">{money(row.profit_percentage)}%</td>
                                        </tr>
                                    ))}
                                </tbody>
                                {reportRows.length > 0 && (
                                    <tfoot className="border-t border-gray-200 bg-gray-50">
                                        <tr>
                                            <td className="px-4 py-3 text-sm font-bold uppercase text-gray-700">Total</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-bold text-gray-900">{quantity(totals.quantity)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-bold text-gray-900">{money(totals.sales)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-bold text-gray-900">{money(totals.cost)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-bold text-gray-900">{money(totals.profit)}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-bold text-gray-900">{money(totals.profitPercent)}%</td>
                                        </tr>
                                    </tfoot>
                                )}
                            </table>
                        </div>
                        {rows.data && (
                            <PaginationFooter paginator={rows} label="sales profit rows" />
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
