import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import ProductSearchSelect from '@/Components/ProductSearchSelect';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { formatDate } from '@/utils/dateFormat';
import { quantityInputProps } from '@/utils/quantityInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

const emptyItem = () => ({
    product_id: '',
    quantity: '',
    unit_cost: '',
});

const lineTotal = (item) =>
    (Number(item.quantity || 0) * Number(item.unit_cost || 0)).toFixed(2);

export default function Form({ products }) {
    const today = new Date().toISOString().slice(0, 10);
    const [confirmingPost, setConfirmingPost] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        receiving_date: today,
        supplier_name: '',
        remarks: '',
        items: [emptyItem()],
    });

    const updateItem = (index, field, value) => {
        const items = [...data.items];
        items[index] = { ...items[index], [field]: value };

        if (field === 'product_id') {
            const product = products.find((item) => String(item.id) === String(value));
            items[index].unit_cost = product?.current_cost ?? items[index].unit_cost;
        }

        setData('items', items);
    };

    const addItem = () => {
        setData('items', [...data.items, emptyItem()]);
    };

    const removeItem = (index) => {
        if (data.items.length === 1) {
            return;
        }

        setData('items', data.items.filter((_, itemIndex) => itemIndex !== index));
    };

    const submit = (event) => {
        event.preventDefault();

        setConfirmingPost(true);
    };

    const postReceiving = () => {
        post(route('receiving.store'), {
            onError: () => setConfirmingPost(false),
        });
    };

    const grandTotal = data.items
        .reduce((sum, item) => sum + Number(lineTotal(item)), 0)
        .toFixed(2);

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        New Receiving
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Posting receiving adds stock and updates product latest cost.
                    </p>
                </div>
            }
        >
            <Head title="New Receiving" />

            <div className="py-8">
                <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <form onSubmit={submit} className="space-y-6">
                        <div className="rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                            <div className="grid gap-6 md:grid-cols-3">
                                <div>
                                    <InputLabel htmlFor="receiving_date" value="Receiving Date" />
                                    <TextInput
                                        id="receiving_date"
                                        type="date"
                                        value={data.receiving_date}
                                        onChange={(event) => setData('receiving_date', event.target.value)}
                                        className="mt-1 block w-full"
                                    />
                                    <InputError message={errors.receiving_date} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="supplier_name" value="Supplier" />
                                    <TextInput
                                        id="supplier_name"
                                        value={data.supplier_name}
                                        onChange={(event) => setData('supplier_name', event.target.value)}
                                        className="mt-1 block w-full"
                                        maxLength="150"
                                    />
                                    <InputError message={errors.supplier_name} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="remarks" value="Remarks" />
                                    <TextInput
                                        id="remarks"
                                        value={data.remarks}
                                        onChange={(event) => setData('remarks', event.target.value)}
                                        className="mt-1 block w-full"
                                        maxLength="255"
                                    />
                                    <InputError message={errors.remarks} className="mt-2" />
                                </div>
                            </div>
                        </div>

                        <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                            <div className="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                                <h3 className="text-sm font-semibold uppercase text-gray-600">Items</h3>
                                <SecondaryButton type="button" onClick={addItem}>Add Item</SecondaryButton>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-gray-200">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Product</th>
                                            <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Quantity</th>
                                            <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Unit Cost</th>
                                            <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total</th>
                                            <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-100 bg-white">
                                        {data.items.map((item, index) => (
                                            <tr key={index}>
                                                <td className="min-w-72 px-4 py-3 align-top">
                                                    <ProductSearchSelect
                                                        products={products}
                                                        value={item.product_id}
                                                        onChange={(productId) => updateItem(index, 'product_id', productId)}
                                                    />
                                                    <InputError message={errors[`items.${index}.product_id`]} className="mt-2" />
                                                </td>
                                                <td className="min-w-36 px-4 py-3 align-top">
                                                    <TextInput
                                                        type="number"
                                                        min="0.001"
                                                        value={item.quantity}
                                                        onChange={(event) => updateItem(index, 'quantity', event.target.value)}
                                                        {...quantityInputProps(item.quantity, (value) => updateItem(index, 'quantity', value))}
                                                        className="block w-full text-right"
                                                    />
                                                    <InputError message={errors[`items.${index}.quantity`]} className="mt-2 text-left" />
                                                </td>
                                                <td className="min-w-36 px-4 py-3 align-top">
                                                    <TextInput
                                                        type="number"
                                                        step="0.01"
                                                        min="0.01"
                                                        value={item.unit_cost}
                                                        onChange={(event) => updateItem(index, 'unit_cost', event.target.value)}
                                                        className="block w-full text-right"
                                                    />
                                                    <InputError message={errors[`items.${index}.unit_cost`]} className="mt-2 text-left" />
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right text-sm font-medium text-gray-900">
                                                    {lineTotal(item)}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                                    <button
                                                        type="button"
                                                        onClick={() => removeItem(index)}
                                                        className="text-sm font-medium text-red-600 hover:text-red-800 disabled:opacity-40"
                                                        disabled={data.items.length === 1}
                                                    >
                                                        Remove
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                    <tfoot className="bg-gray-50">
                                        <tr>
                                            <td colSpan="3" className="px-4 py-3 text-right text-sm font-semibold text-gray-700">
                                                Total
                                            </td>
                                            <td className="px-4 py-3 text-right text-sm font-semibold text-gray-900">
                                                {grandTotal}
                                            </td>
                                            <td />
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <InputError message={errors.items} className="px-4 py-3" />
                        </div>

                        <div className="flex items-center justify-end gap-3">
                            <Link href={route('receiving.index')}>
                                <SecondaryButton>Cancel</SecondaryButton>
                            </Link>
                            <PrimaryButton disabled={processing}>Post Receiving</PrimaryButton>
                        </div>
                    </form>

                    <Modal show={confirmingPost} onClose={() => setConfirmingPost(false)} maxWidth="lg">
                        <div className="p-6">
                            <div className="text-xs font-bold uppercase tracking-wide text-blue-700">Confirm Receiving</div>
                            <h3 className="mt-2 text-lg font-semibold text-gray-900">Post this receiving transaction?</h3>
                            <p className="mt-1 text-sm text-gray-500">
                                This will add stock movements and update product latest costs.
                            </p>
                            <div className="mt-5 grid gap-3 sm:grid-cols-3">
                                <div className="rounded-md border border-gray-200 bg-gray-50 p-4">
                                    <div className="text-xs font-bold uppercase tracking-wide text-gray-500">Date</div>
                                    <div className="mt-1 font-semibold text-gray-900">{formatDate(data.receiving_date)}</div>
                                </div>
                                <div className="rounded-md border border-gray-200 bg-gray-50 p-4">
                                    <div className="text-xs font-bold uppercase tracking-wide text-gray-500">Lines</div>
                                    <div className="mt-1 font-semibold text-gray-900">{data.items.length}</div>
                                </div>
                                <div className="rounded-md border border-gray-200 bg-gray-50 p-4">
                                    <div className="text-xs font-bold uppercase tracking-wide text-gray-500">Total Cost</div>
                                    <div className="mt-1 font-semibold text-gray-900">{grandTotal}</div>
                                </div>
                            </div>
                            <div className="mt-6 flex justify-end gap-3">
                                <SecondaryButton type="button" onClick={() => setConfirmingPost(false)}>Review</SecondaryButton>
                                <PrimaryButton type="button" onClick={postReceiving} disabled={processing}>Confirm Post</PrimaryButton>
                            </div>
                        </div>
                    </Modal>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
