import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useMemo } from 'react';

const blankItem = { fee_type_id: '', description: '', amount: '0.00' };
const money = (value) => Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function Field({ label, error, children }) {
    return (
        <div>
            <InputLabel value={label} />
            <div className="mt-1">{children}</div>
            <InputError message={error} className="mt-1" />
        </div>
    );
}

export default function Form({ billing, options, nextBillingNo, nextPaymentNo }) {
    const edit = !!billing;
    const locked = billing?.status === 'Void';
    const { data, setData, post, patch, processing, errors } = useForm({
        billing_no: billing?.billing_no || nextBillingNo || '',
        enrollment_header_id: billing?.enrollment_header_id || '',
        billing_date: billing?.billing_date || new Date().toISOString().slice(0, 10),
        remarks: billing?.remarks || '',
        items: billing?.items?.length ? billing.items : [{ ...blankItem }],
    });

    const paymentForm = useForm({
        payment_no: nextPaymentNo || '',
        payment_date: new Date().toISOString().slice(0, 10),
        amount: billing?.balance_amount || '',
        payment_method: 'Cash',
        reference_no: '',
        remarks: '',
    });

    const selectedEnrollment = options.enrollments.find((enrollment) => String(enrollment.id) === String(data.enrollment_header_id));
    const totals = useMemo(() => {
        const total = data.items.reduce((sum, item) => sum + Number(item.amount || 0), 0);
        const paid = Number(billing?.paid_amount || 0);
        const balance = Math.max(total - paid, 0);
        return { total, paid, balance };
    }, [data.items, billing?.paid_amount]);

    const setItem = (index, key, value) => {
        const items = [...data.items];
        items[index] = { ...items[index], [key]: value };

        if (key === 'fee_type_id') {
            const feeType = options.feeTypes.find((type) => String(type.id) === String(value));
            if (feeType && !items[index].description) {
                items[index].description = feeType.fee_name;
            }
        }

        setData('items', items);
    };

    const addItem = () => setData('items', [...data.items, { ...blankItem }]);
    const removeItem = (index) => setData('items', data.items.filter((_, itemIndex) => itemIndex !== index));

    const submit = (event) => {
        event.preventDefault();
        if (edit) {
            patch(route('billing.update', billing.id));
            return;
        }
        post(route('billing.store'));
    };

    const postPayment = (event) => {
        event.preventDefault();
        paymentForm.post(route('billing.payment', billing.id), {
            preserveScroll: true,
            onSuccess: () => paymentForm.reset('reference_no', 'remarks'),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">{edit ? 'Billing Assessment' : 'New Billing Assessment'}</h2>
                    <p className="text-sm text-slate-500">Create assessment lines and post student payments.</p>
                </div>
            }
        >
            <Head title={edit ? 'Billing Assessment' : 'New Billing Assessment'} />
            <div className="mx-auto max-w-6xl space-y-5 px-4 py-8">
                {locked && (
                    <div className="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        This billing record is voided and can no longer be edited.
                    </div>
                )}

                <form onSubmit={submit} className="space-y-5">
                    <section className="sw-panel p-5">
                        <h3 className="mb-4 text-base font-bold text-slate-900">Assessment Header</h3>
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            <Field label="Billing No." error={errors.billing_no}>
                                <TextInput disabled={locked} value={data.billing_no} onChange={(event) => setData('billing_no', event.target.value)} className="w-full" />
                            </Field>
                            <Field label="Billing Date" error={errors.billing_date}>
                                <TextInput disabled={locked} type="date" value={data.billing_date} onChange={(event) => setData('billing_date', event.target.value)} className="w-full" />
                            </Field>
                            <Field label="Enrollment" error={errors.enrollment_header_id}>
                                <select disabled={locked || edit} value={data.enrollment_header_id} onChange={(event) => setData('enrollment_header_id', event.target.value)} className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-slate-100">
                                    <option value="">Select enrollment</option>
                                    {options.enrollments.map((enrollment) => <option key={enrollment.id} value={enrollment.id}>{enrollment.label}</option>)}
                                </select>
                            </Field>
                        </div>
                        {selectedEnrollment && <div className="mt-3 rounded-md bg-blue-50 px-3 py-2 text-sm text-blue-800">{selectedEnrollment.label}</div>}
                    </section>

                    <section className="sw-panel p-5">
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 className="text-base font-bold text-slate-900">Assessment Lines</h3>
                                <p className="text-sm text-slate-500">Add tuition, miscellaneous, and other school fees.</p>
                            </div>
                            {!locked && <SecondaryButton type="button" onClick={addItem}>Add Line</SecondaryButton>}
                        </div>
                        <InputError message={errors.items} className="mb-3" />
                        <div className="space-y-3">
                            {data.items.map((item, index) => (
                                <div key={index} className="grid gap-3 rounded-md border border-slate-200 p-3 md:grid-cols-[180px_1fr_160px_auto]">
                                    <select disabled={locked} value={item.fee_type_id || ''} onChange={(event) => setItem(index, 'fee_type_id', event.target.value)} className="rounded-md border-slate-300 text-sm disabled:bg-slate-100">
                                        <option value="">Fee type</option>
                                        {options.feeTypes.map((type) => <option key={type.id} value={type.id}>{type.fee_code} - {type.fee_name}</option>)}
                                    </select>
                                    <TextInput disabled={locked} value={item.description} onChange={(event) => setItem(index, 'description', event.target.value)} placeholder="Description" className="w-full" />
                                    <TextInput disabled={locked} type="number" value={item.amount} onChange={(event) => setItem(index, 'amount', event.target.value)} className="w-full text-right" />
                                    {!locked && data.items.length > 1 && (
                                        <button type="button" onClick={() => removeItem(index)} className="rounded-md px-3 py-2 text-sm font-bold text-red-600 hover:bg-red-50">Remove</button>
                                    )}
                                    <InputError message={errors[`items.${index}.description`]} className="md:col-span-4" />
                                    <InputError message={errors[`items.${index}.amount`]} className="md:col-span-4" />
                                </div>
                            ))}
                        </div>
                        <div className="mt-5 grid gap-3 md:grid-cols-3">
                            <div className="rounded-md bg-slate-50 p-4 text-sm"><div className="text-slate-500">Assessment</div><div className="text-xl font-black">{money(totals.total)}</div></div>
                            <div className="rounded-md bg-slate-50 p-4 text-sm"><div className="text-slate-500">Paid</div><div className="text-xl font-black">{money(totals.paid)}</div></div>
                            <div className="rounded-md bg-blue-50 p-4 text-sm text-blue-900"><div className="text-blue-600">Balance</div><div className="text-xl font-black">{money(totals.balance)}</div></div>
                        </div>
                    </section>

                    <section className="sw-panel p-5">
                        <Field label="Remarks" error={errors.remarks}>
                            <textarea disabled={locked} value={data.remarks} onChange={(event) => setData('remarks', event.target.value)} className="min-h-24 w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-slate-100" />
                        </Field>
                    </section>

                    <div className="flex justify-end gap-3">
                        <Link href={route('billing.index')}>
                            <SecondaryButton type="button">Back</SecondaryButton>
                        </Link>
                        {!locked && <PrimaryButton disabled={processing}>{processing ? 'Saving...' : 'Save Assessment'}</PrimaryButton>}
                    </div>
                </form>

                {edit && (
                    <section className="sw-panel p-5">
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 className="text-base font-bold text-slate-900">Payments</h3>
                                <p className="text-sm text-slate-500">Post payment and review receipt history.</p>
                            </div>
                            <div className="rounded-md bg-green-50 px-3 py-2 text-sm font-bold text-green-800">Current Balance: {money(billing.balance_amount)}</div>
                        </div>

                        {!locked && Number(billing.balance_amount || 0) > 0 && (
                            <form onSubmit={postPayment} className="mb-5 grid gap-3 rounded-md border border-slate-200 p-3 md:grid-cols-3">
                                <Field label="Payment No." error={paymentForm.errors.payment_no}>
                                    <TextInput value={paymentForm.data.payment_no} onChange={(event) => paymentForm.setData('payment_no', event.target.value)} className="w-full" />
                                </Field>
                                <Field label="Payment Date" error={paymentForm.errors.payment_date}>
                                    <TextInput type="date" value={paymentForm.data.payment_date} onChange={(event) => paymentForm.setData('payment_date', event.target.value)} className="w-full" />
                                </Field>
                                <Field label="Amount" error={paymentForm.errors.amount}>
                                    <TextInput type="number" value={paymentForm.data.amount} onChange={(event) => paymentForm.setData('amount', event.target.value)} className="w-full text-right" />
                                </Field>
                                <Field label="Method" error={paymentForm.errors.payment_method}>
                                    <select value={paymentForm.data.payment_method} onChange={(event) => paymentForm.setData('payment_method', event.target.value)} className="w-full rounded-md border-slate-300 text-sm">
                                        {['Cash', 'GCash', 'Bank Transfer', 'Card', 'Check', 'Other'].map((method) => <option key={method}>{method}</option>)}
                                    </select>
                                </Field>
                                <Field label="Reference No." error={paymentForm.errors.reference_no}>
                                    <TextInput value={paymentForm.data.reference_no} onChange={(event) => paymentForm.setData('reference_no', event.target.value)} className="w-full" />
                                </Field>
                                <div className="flex items-end">
                                    <PrimaryButton disabled={paymentForm.processing}>{paymentForm.processing ? 'Posting...' : 'Post Payment'}</PrimaryButton>
                                </div>
                            </form>
                        )}

                        <div className="overflow-x-auto rounded-md border border-slate-200">
                            <table className="min-w-full">
                                <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="p-3">Payment No.</th>
                                        <th className="p-3">Date</th>
                                        <th className="p-3">Method</th>
                                        <th className="p-3">Reference</th>
                                        <th className="p-3 text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {billing.payments.map((payment) => (
                                        <tr key={payment.id} className="border-t">
                                            <td className="p-3 text-sm font-semibold">{payment.payment_no}</td>
                                            <td className="p-3 text-sm">{payment.payment_date}</td>
                                            <td className="p-3 text-sm">{payment.payment_method}</td>
                                            <td className="p-3 text-sm">{payment.reference_no || '-'}</td>
                                            <td className="p-3 text-right text-sm font-bold">{money(payment.amount)}</td>
                                        </tr>
                                    ))}
                                    {billing.payments.length === 0 && (
                                        <tr>
                                            <td colSpan="5" className="p-6 text-center text-sm text-slate-500">No payments yet.</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
