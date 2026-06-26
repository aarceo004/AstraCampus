import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { formatDate, formatDateTime } from '@/utils/dateFormat';
import { Head, Link } from '@inertiajs/react';

const quantity = (value) => Number(value ?? 0).toFixed(2);
const money = (value) => Number(value ?? 0).toFixed(2);
const gridLine = '1px solid #64748b';
const tableStyle = {
    borderCollapse: 'separate',
    borderSpacing: 0,
    width: '100%',
    borderTop: gridLine,
    borderLeft: gridLine,
};
const cellBorderStyle = {
    borderRight: gridLine,
    borderBottom: gridLine,
    boxShadow: 'inset -1px -1px 0 #64748b',
};
const firstCellStyle = {
    ...cellBorderStyle,
    borderLeft: gridLine,
    boxShadow: 'inset 1px 0 0 #64748b, inset -1px -1px 0 #64748b',
};
const thStyle = { ...cellBorderStyle, backgroundColor: '#f3f4f6' };
const firstThStyle = { ...firstCellStyle, backgroundColor: '#f3f4f6' };
const tdStyle = cellBorderStyle;
const textBoxStyle = {
    border: gridLine,
    outline: gridLine,
    outlineOffset: '-1px',
    boxShadow: 'inset 0 0 0 1px #64748b',
    minHeight: '42px',
    backgroundColor: '#ffffff',
};

export default function Print({ adjustment, settings }) {
    const totalCost = adjustment.details.reduce(
        (sum, detail) => sum + (Number(detail.quantity ?? 0) * Number(detail.unit_cost ?? 0)),
        0,
    );

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 print:hidden sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">Adjustment Printout</h2>
                        <p className="mt-1 text-sm text-gray-500">Preview and print this inventory adjustment document.</p>
                    </div>
                    <div className="flex gap-2">
                        <Link href={route('inventory-adjustments.show', adjustment.id)}>
                            <SecondaryButton>Back to Details</SecondaryButton>
                        </Link>
                        <PrimaryButton type="button" onClick={() => window.print()}>Print</PrimaryButton>
                    </div>
                </div>
            }
        >
            <Head title={`Print ${adjustment.adjustment_no}`} />

            <style>{printStyles}</style>

            <main className="document-page py-8">
                <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                    <div className="document-paper rounded-md border border-gray-200 bg-white p-8 text-sm text-gray-900 shadow-sm">
                        <DocumentHeader settings={settings} title="Inventory Adjustment" />

                        <section className="mt-6 grid grid-cols-2 gap-x-10 gap-y-2">
                            <Info label="Adjustment No" value={adjustment.adjustment_no} />
                            <Info label="Status" value={adjustment.status} />
                            <Info label="Adjustment Date" value={formatDate(adjustment.adjustment_date)} />
                            <Info label="Type" value={adjustment.adjustment_type} />
                            <Info label="Posted By" value={adjustment.posted_by?.name || '-'} />
                            <Info label="Posted At" value={formatDateTime(adjustment.posted_at)} />
                        </section>

                        <ItemsTable details={adjustment.details} totalCost={totalCost} />

                        <section className="mt-5 grid grid-cols-2 gap-8">
                            <TextBlock label="Remarks" value={adjustment.remarks || '-'} />
                            <TextBlock label="Cancellation Reason" value={adjustment.cancellation_reason || '-'} />
                        </section>

                        <SignatureBlock />
                    </div>
                </div>
            </main>
        </AuthenticatedLayout>
    );
}

function DocumentHeader({ settings, title }) {
    return (
        <header>
            {settings.report_show_company_header !== false && (
                <div className="text-sm">
                    <div className="text-base font-bold uppercase">{settings.store_name || 'StoreWise'}</div>
                    {settings.store_address && <div>{settings.store_address}</div>}
                    <div className="flex gap-4">
                        {settings.store_contact_no && <span>{settings.store_contact_no}</span>}
                        {settings.store_tin && <span>TIN: {settings.store_tin}</span>}
                    </div>
                </div>
            )}
            <div className="mt-5 border-y border-gray-300 py-3 text-center text-xl font-bold uppercase tracking-wide">
                {title}
            </div>
        </header>
    );
}

function Info({ label, value }) {
    return (
        <div className="grid grid-cols-[130px_1fr] gap-3">
            <span className="font-semibold text-gray-600">{label}</span>
            <span>{value}</span>
        </div>
    );
}

function TextBlock({ label, value }) {
    return (
        <div>
            <div className="font-semibold text-gray-600">{label}</div>
            <div style={textBoxStyle} className="document-text-box mt-1 min-h-14 border border-gray-300 bg-white p-2">{value}</div>
        </div>
    );
}

function ItemsTable({ details, totalCost }) {
    return (
        <table
            border="1"
            cellPadding="0"
            cellSpacing="0"
            rules="all"
            style={tableStyle}
            className="document-table mt-6 w-full border-collapse text-sm"
        >
            <thead>
                <tr className="bg-gray-100">
                    <th style={firstThStyle} className="px-3 py-2 text-left">Product</th>
                    <th style={thStyle} className="px-3 py-2 text-right">Quantity</th>
                    <th style={thStyle} className="px-3 py-2 text-right">Unit Cost</th>
                    <th style={thStyle} className="px-3 py-2 text-right">Line Cost</th>
                </tr>
            </thead>
            <tbody>
                {details.map((detail) => (
                    <tr key={detail.id}>
                        <td style={firstCellStyle} className="px-3 py-2">
                            <div className="font-semibold">{detail.product?.product_code || '-'}</div>
                            <div>{detail.product?.product_name || '-'}</div>
                        </td>
                        <td style={tdStyle} className="whitespace-nowrap px-3 py-2 text-right">
                            {quantity(detail.quantity)} {detail.product?.uom || ''}
                        </td>
                        <td style={tdStyle} className="whitespace-nowrap px-3 py-2 text-right">{money(detail.unit_cost)}</td>
                        <td style={tdStyle} className="whitespace-nowrap px-3 py-2 text-right">
                            {money(Number(detail.quantity ?? 0) * Number(detail.unit_cost ?? 0))}
                        </td>
                    </tr>
                ))}
            </tbody>
            <tfoot>
                <tr>
                    <td style={firstCellStyle} colSpan="3" className="px-3 py-2 text-right font-bold">Total</td>
                    <td style={tdStyle} className="px-3 py-2 text-right font-bold">{money(totalCost)}</td>
                </tr>
            </tfoot>
        </table>
    );
}

function SignatureBlock() {
    return (
        <section className="mt-16 grid grid-cols-3 gap-10 text-center text-xs">
            <div>
                <div className="mx-auto mb-2 h-px w-36 bg-gray-700" />
                <div>Prepared By</div>
            </div>
            <div>
                <div className="mx-auto mb-2 h-px w-36 bg-gray-700" />
                <div>Checked By</div>
            </div>
            <div>
                <div className="mx-auto mb-2 h-px w-36 bg-gray-700" />
                <div>Approved By</div>
            </div>
        </section>
    );
}

const printStyles = `
    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        body {
            background: white !important;
        }

        aside + div > nav,
        aside + div > header,
        aside,
        .print\\:hidden {
            display: none !important;
        }

        aside + div {
            padding-left: 0 !important;
        }

        .document-page {
            padding: 0 !important;
            background: white !important;
        }

        .document-page > div {
            max-width: 190mm !important;
            padding: 0 !important;
            margin: 0 auto !important;
        }

        .document-paper {
            border: 1px solid #e5e7eb !important;
            box-shadow: none !important;
            padding: 10mm !important;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }

        .document-table {
            border-collapse: separate !important;
            border-spacing: 0 !important;
            border-top: 1px solid #64748b !important;
            border-left: 1px solid #64748b !important;
        }

        .document-table th,
        .document-table td {
            border-right: 1px solid #64748b !important;
            border-bottom: 1px solid #64748b !important;
            box-shadow: inset -1px -1px 0 #64748b !important;
        }

        .document-table th:first-child,
        .document-table td:first-child {
            border-left: 1px solid #64748b !important;
            box-shadow: inset 1px 0 0 #64748b, inset -1px -1px 0 #64748b !important;
        }

        .document-table thead tr {
            background: #f3f4f6 !important;
        }

        .document-text-box {
            border: 1px solid #64748b !important;
            box-shadow: inset 0 0 0 1px #64748b !important;
            min-height: 14mm !important;
            background: #ffffff !important;
        }
    }
`;
