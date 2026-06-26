import { Head, Link } from '@inertiajs/react';
import { formatDateTime } from '@/utils/dateFormat';

const quantity = (value) => Number(value ?? 0).toFixed(2);
const money = (value) => Number(value ?? 0).toFixed(2);

const filterText = (filters) =>
    Object.entries(filters)
        .filter(([, value]) => value !== '' && value !== false && value !== null && value !== undefined)
        .map(([key, value]) => `${key.replaceAll('_', ' ')}: ${value === true ? 'Yes' : value}`)
        .join(' | ');

function InventoryBalanceTable({ rows }) {
    return (
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th className="num">Total In</th>
                    <th className="num">Total Out</th>
                    <th className="num">Current Stock</th>
                    <th className="num">Current Cost</th>
                    <th className="num">Stock Value</th>
                </tr>
            </thead>
            <tbody>
                {rows.map((row) => (
                    <tr key={row.id}>
                        <td>
                            <strong>{row.product_code}</strong>
                            <br />
                            {row.product_name}
                        </td>
                        <td>{row.category?.category_code || '-'}</td>
                        <td className="num">{quantity(row.total_in)}</td>
                        <td className="num">{quantity(row.total_out)}</td>
                        <td className="num">{quantity(row.current_stock)} {row.uom}</td>
                        <td className="num">{money(row.current_cost)}</td>
                        <td className="num">{money(Number(row.current_stock ?? 0) * Number(row.current_cost ?? 0))}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

function SalesProfitSummary({ summary }) {
    const totals = {
        sales: summary?.total_sales ?? 0,
        cost: summary?.total_cost ?? 0,
        profit: summary?.total_profit ?? 0,
        profitPercent: summary?.profit_percentage ?? 0,
    };

    return (
        <div className="summary-grid">
            <div>
                <span>Total Sales</span>
                <strong>{money(totals.sales)}</strong>
            </div>
            <div>
                <span>Total Cost</span>
                <strong>{money(totals.cost)}</strong>
            </div>
            <div>
                <span>Total Profit</span>
                <strong>{money(totals.profit)}</strong>
            </div>
            <div>
                <span>Profit %</span>
                <strong>{money(totals.profitPercent)}%</strong>
            </div>
        </div>
    );
}

function SalesProfitTable({ rows, summary }) {
    const totals = {
        quantity: summary?.total_quantity ?? 0,
        sales: summary?.total_sales ?? 0,
        cost: summary?.total_cost ?? 0,
        profit: summary?.total_profit ?? 0,
        profitPercent: summary?.profit_percentage ?? 0,
    };

    return (
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th className="num">Quantity</th>
                    <th className="num">Sales</th>
                    <th className="num">Cost</th>
                    <th className="num">Profit</th>
                    <th className="num">Profit %</th>
                </tr>
            </thead>
            <tbody>
                {rows.map((row) => (
                    <tr key={row.product_id}>
                        <td>
                            <strong>{row.product_code}</strong>
                            <br />
                            {row.product_name}
                        </td>
                        <td className="num">{quantity(row.total_quantity)} {row.uom}</td>
                        <td className="num">{money(row.sales_amount)}</td>
                        <td className="num">{money(row.cost_amount)}</td>
                        <td className="num">{money(row.profit_amount)}</td>
                    <td className="num">{money(row.profit_percentage)}%</td>
                </tr>
            ))}
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td className="num"><strong>{quantity(totals.quantity)}</strong></td>
                    <td className="num"><strong>{money(totals.sales)}</strong></td>
                    <td className="num"><strong>{money(totals.cost)}</strong></td>
                    <td className="num"><strong>{money(totals.profit)}</strong></td>
                    <td className="num"><strong>{money(totals.profitPercent)}%</strong></td>
                </tr>
            </tfoot>
        </table>
    );
}

function GenericReportSummary({ summary }) {
    const entries = Object.entries(summary ?? {});

    if (entries.length === 0) {
        return null;
    }

    return (
        <div className="summary-grid">
            {entries.map(([label, value]) => (
                <div key={label}>
                    <span>{label}</span>
                    <strong>{value}</strong>
                </div>
            ))}
        </div>
    );
}

function GenericReportTable({ columns, rows }) {
    return (
        <table>
            <thead>
                <tr>
                    {columns.map((column) => (
                        <th key={column.key} className={column.align === 'right' ? 'num' : ''}>
                            {column.label}
                        </th>
                    ))}
                </tr>
            </thead>
            <tbody>
                {rows.map((row, index) => (
                    <tr key={index}>
                        {columns.map((column) => (
                            <td key={column.key} className={column.align === 'right' ? 'num' : ''}>
                                {row[column.key] ?? '-'}
                            </td>
                        ))}
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

export default function Print({ report }) {
    const print = () => window.print();
    const rows = report.rows ?? [];
    const settings = report.settings ?? {};

    return (
        <div className="min-h-screen bg-gray-100 text-gray-900 print:bg-white">
            <Head title={`${report.title} Printout`} />

            <style>{`
                @media print {
                    @page {
                        size: landscape;
                        margin: 12mm;
                    }

                    .no-print {
                        display: none !important;
                    }

                    .paper {
                        box-shadow: none !important;
                        border: 1px solid #e5e7eb !important;
                        margin: 0 auto !important;
                        max-width: none !important;
                        padding: 28px !important;
                        print-color-adjust: exact;
                        -webkit-print-color-adjust: exact;
                    }
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 14px;
                }

                th,
                td {
                    border: 1px solid #d1d5db;
                    padding: 9px 10px;
                    vertical-align: top;
                }

                th {
                    background: #f3f4f6;
                    font-weight: 700;
                    text-align: left;
                }

                .num {
                    text-align: right;
                    white-space: nowrap;
                }

                .summary-grid {
                    display: grid;
                    grid-template-columns: repeat(4, minmax(0, 1fr));
                    gap: 12px;
                    margin-bottom: 16px;
                }

                .summary-grid div {
                    border: 1px solid #d1d5db;
                    padding: 12px 14px;
                }

                .summary-grid span {
                    display: block;
                    color: #6b7280;
                    font-size: 13px;
                    margin-bottom: 4px;
                }

                .summary-grid strong {
                    display: block;
                    color: #111827;
                    font-size: 18px;
                }

                tfoot td {
                    background: #f9fafb;
                }
            `}</style>

            <div className="no-print border-b border-gray-200 bg-white px-6 py-4">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-3">
                    <Link href={route(`reports.${report.type}`)} className="text-sm font-medium text-gray-700 hover:text-gray-900">
                        Back to Preview
                    </Link>
                    <button
                        type="button"
                        onClick={print}
                        className="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700"
                    >
                        Print
                    </button>
                </div>
            </div>

            <main className="px-6 py-6">
                <div className="paper mx-auto max-w-7xl border border-gray-200 bg-white p-8 shadow-sm">
                    <div className="mb-6">
                        {settings.report_show_company_header !== false && (
                            <div className="mb-3 text-sm text-gray-600">
                                <div className="font-semibold uppercase tracking-wide text-gray-500">
                                    {settings.store_name || 'StoreWise'}
                                </div>
                                {settings.store_address && <div>{settings.store_address}</div>}
                                <div className="flex flex-wrap gap-x-4">
                                    {settings.store_contact_no && <span>{settings.store_contact_no}</span>}
                                    {settings.store_tin && <span>TIN: {settings.store_tin}</span>}
                                </div>
                            </div>
                        )}
                        <h1 className="mt-1 text-2xl font-bold text-gray-900">{report.title}</h1>
                        <div className="mt-2 text-sm text-gray-600">
                            Generated: {formatDateTime(report.generated_at)}
                        </div>
                        {filterText(report.filters) && (
                            <div className="mt-1 text-sm text-gray-600">
                                {filterText(report.filters)}
                            </div>
                        )}
                    </div>

                    {rows.length === 0 && (
                        <div className="border border-gray-200 px-4 py-8 text-center text-sm text-gray-500">
                            No report rows found.
                        </div>
                    )}

                    {rows.length > 0 && report.type === 'inventory-balance' && (
                        <InventoryBalanceTable rows={rows} />
                    )}
                    {rows.length > 0 && report.type === 'sales-profit' && (
                        <>
                            <SalesProfitSummary summary={report.summary} />
                            <SalesProfitTable rows={rows} summary={report.summary} />
                        </>
                    )}
                    {rows.length > 0 && report.columns && !['inventory-balance', 'sales-profit'].includes(report.type) && (
                        <>
                            <GenericReportSummary summary={report.summary_cards} />
                            <GenericReportTable columns={report.columns} rows={rows} />
                        </>
                    )}
                </div>
            </main>
        </div>
    );
}
