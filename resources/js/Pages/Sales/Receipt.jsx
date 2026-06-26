import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { formatDateTime } from '@/utils/dateFormat';
import { Head, Link } from '@inertiajs/react';

export default function Receipt({ sale, settings }) {
    const store = settings ?? {};
    const money = (value) => Number(value || 0).toFixed(2);
    const quantity = (value) => Number(value || 0).toFixed(2);

    const printReceipt = () => {
        window.print();
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 print:hidden sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Sales Receipt
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Preview and print the POS receipt for this transaction.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link href={route('sales.create')}>
                            <SecondaryButton>Back to POS</SecondaryButton>
                        </Link>
                        <Link href={route('sales.index')}>
                            <SecondaryButton>Back to History</SecondaryButton>
                        </Link>
                        <PrimaryButton type="button" onClick={printReceipt}>Print Receipt</PrimaryButton>
                    </div>
                </div>
            }
        >
            <Head title={`Receipt ${sale.transaction_no}`} />

            <style>{`
                @media print {
                    @page {
                        size: ${store.receipt_paper_width ?? '80mm'} auto;
                        margin: 6mm;
                    }

                    body {
                        background: white !important;
                    }

                    nav,
                    header,
                    .print\\:hidden {
                        display: none !important;
                    }

                    .receipt-page {
                        padding: 0 !important;
                    }

                    .receipt-paper {
                        width: 100% !important;
                        max-width: none !important;
                        border: 0 !important;
                        box-shadow: none !important;
                        padding: 0 !important;
                    }
                }
            `}</style>

            <div className="receipt-page py-8">
                <div className="mx-auto max-w-md px-4 sm:px-6 lg:px-8">
                    <div className="receipt-paper rounded-md border border-gray-200 bg-white p-6 font-mono text-sm text-gray-900 shadow-sm">
                        <div className="text-center">
                            <div className="text-lg font-bold tracking-wide">{store.store_name || 'StoreWise'}</div>
                            {store.receipt_show_store_info && (
                                <div className="mt-1 space-y-0.5 text-xs text-gray-600">
                                    {store.store_address && <div>{store.store_address}</div>}
                                    {store.store_contact_no && <div>{store.store_contact_no}</div>}
                                    {store.store_tin && <div>TIN: {store.store_tin}</div>}
                                </div>
                            )}
                            <div className="mt-1 text-xs text-gray-600">{store.receipt_header || 'POS Sales Receipt'}</div>
                        </div>

                        <div className="my-4 border-t border-dashed border-gray-300" />

                        <div className="space-y-1 text-xs">
                            <div className="flex justify-between gap-4">
                                <span>Transaction</span>
                                <span className="text-right">{sale.transaction_no}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span>Date</span>
                                <span className="text-right">{formatDateTime(sale.transaction_date)}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span>Cashier</span>
                                <span className="text-right">{sale.cashier?.name || '-'}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span>Status</span>
                                <span className="text-right">{sale.status}</span>
                            </div>
                        </div>

                        <div className="my-4 border-t border-dashed border-gray-300" />

                        <div className="space-y-3">
                            {sale.items.map((item) => (
                                <div key={item.id}>
                                    <div className="font-semibold">
                                        {item.product?.product_code} {item.product?.product_name}
                                    </div>
                                    <div className="mt-1 flex justify-between gap-4 text-xs">
                                        <span>
                                            {quantity(item.quantity)} {item.product?.uom} x {money(item.selling_price)}
                                        </span>
                                        <span>{money(item.sales_amount)}</span>
                                    </div>
                                </div>
                            ))}
                        </div>

                        <div className="my-4 border-t border-dashed border-gray-300" />

                        <div className="space-y-1">
                            {Number(sale.discount_amount || 0) > 0 && (
                                <>
                                    <div className="flex justify-between gap-4">
                                        <span>Gross</span>
                                        <span>{money(sale.gross_amount)}</span>
                                    </div>
                                    <div className="flex justify-between gap-4">
                                        <span>Discount</span>
                                        <span>-{money(sale.discount_amount)}</span>
                                    </div>
                                </>
                            )}
                            <div className="flex justify-between gap-4 font-semibold">
                                <span>Net Total</span>
                                <span>{money(sale.total_amount)}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span>Amount Paid</span>
                                <span>{money(sale.amount_paid)}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span>Change</span>
                                <span>{money(sale.change_amount)}</span>
                            </div>
                        </div>

                        {sale.status === 'Voided' && (
                            <>
                                <div className="my-4 border-t border-dashed border-gray-300" />
                                <div className="text-center text-xs font-semibold uppercase">
                                    Voided Transaction
                                </div>
                                <div className="mt-1 text-center text-xs">
                                    {sale.void_reason}
                                </div>
                            </>
                        )}

                        <div className="my-4 border-t border-dashed border-gray-300" />

                        <div className="text-center text-xs text-gray-600">
                            {store.receipt_footer || 'Thank you for your purchase.'}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
