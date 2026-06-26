import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import ReportTabs from './Partials/ReportTabs';
import { Head, router, useForm } from '@inertiajs/react';

export default function SimpleReport({ report }) {
    const routeBase = `reports.${report.type}`;
    const { data, setData, get, processing } = useForm(report.filters ?? {});
    const rows = report.rows?.data ?? report.rows ?? [];
    const summary = report.summary ?? {};

    const submit = (event) => {
        event.preventDefault();

        get(route(routeBase), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route(routeBase), {}, {
            preserveScroll: true,
        });
    };

    const fieldClass = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Reports</h2>
                    <p className="mt-1 text-sm text-gray-500">Preview, print, and export reports for inventory and sales.</p>
                </div>
            }
        >
            <Head title={report.title} />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <ReportTabs />

                    <form
                        onSubmit={submit}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm lg:grid-cols-[repeat(auto-fit,minmax(180px,1fr))_auto]"
                    >
                        {report.filterFields.map((field) => (
                            <div key={field.key}>
                                <label className="block text-sm font-medium text-gray-700">{field.label}</label>
                                {field.type === 'select' ? (
                                    <select
                                        value={data[field.key] ?? ''}
                                        onChange={(event) => setData(field.key, event.target.value)}
                                        className={fieldClass}
                                    >
                                        {field.options.map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <TextInput
                                        type={field.type}
                                        value={data[field.key] ?? ''}
                                        onChange={(event) => setData(field.key, event.target.value)}
                                        className="mt-1 block w-full"
                                        placeholder={field.placeholder ?? ''}
                                    />
                                )}
                            </div>
                        ))}

                        <div className="flex flex-wrap items-end gap-2">
                            <PrimaryButton disabled={processing}>Preview</PrimaryButton>
                            <SecondaryButton type="button" onClick={reset}>Reset</SecondaryButton>
                            <a
                                href={route(`${routeBase}.print`, data)}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition duration-150 ease-in-out hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Print
                            </a>
                            <a
                                href={route(`${routeBase}.excel`, data)}
                                className="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-emerald-800 shadow-sm transition duration-150 ease-in-out hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                            >
                                Excel
                            </a>
                            <a
                                href={route(`${routeBase}.pdf`, data)}
                                className="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-red-800 shadow-sm transition duration-150 ease-in-out hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
                            >
                                PDF
                            </a>
                        </div>
                    </form>

                    <div className="grid gap-4 md:grid-cols-4">
                        {Object.entries(summary).map(([label, value]) => (
                            <div key={label} className="rounded-md border border-gray-200 bg-white p-4 shadow-sm">
                                <div className="text-sm text-gray-500">{label}</div>
                                <div className="mt-1 text-2xl font-semibold text-gray-900">{value}</div>
                            </div>
                        ))}
                    </div>

                    <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        {report.columns.map((column) => (
                                            <th key={column.key} className={`px-4 py-3 text-${column.align ?? 'left'} text-xs font-semibold uppercase text-gray-500`}>
                                                {column.label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {rows.length === 0 && (
                                        <tr>
                                            <td colSpan={report.columns.length} className="px-4 py-8 text-center text-sm text-gray-500">
                                                No report rows found.
                                            </td>
                                        </tr>
                                    )}

                                    {rows.map((row, index) => (
                                        <tr key={`${report.type}-${index}`}>
                                            {report.columns.map((column) => (
                                                <td key={column.key} className={`whitespace-nowrap px-4 py-3 text-${column.align ?? 'left'} text-sm text-gray-700`}>
                                                    {row[column.key] ?? '-'}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        {report.rows?.data && (
                            <PaginationFooter paginator={report.rows} label="report rows" />
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
