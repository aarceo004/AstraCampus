import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import ProductSearchSelect from '@/Components/ProductSearchSelect';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { formatDate } from '@/utils/dateFormat';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Form({ products }) {
    const today = new Date().toISOString().slice(0, 10);
    const [confirmingPost, setConfirmingPost] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        product_id: '',
        cost: '',
        effective_date: today,
        remarks: '',
    });

    const selectedProduct = products.find(
        (product) => String(product.id) === String(data.product_id),
    );

    const submit = (event) => {
        event.preventDefault();

        setConfirmingPost(true);
    };

    const postCost = () => {
        post(route('product-costs.store'), {
            onError: () => setConfirmingPost(false),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Post Cost Override
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Use this for initial cost setup or manual correction. Receiving updates product cost automatically.
                    </p>
                </div>
            }
        >
            <Head title="Post Cost Override" />

            <div className="py-8">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-6 rounded-md border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <div>
                            <InputLabel htmlFor="product_id" value="Product" />
                            <ProductSearchSelect
                                id="product_id"
                                products={products}
                                value={data.product_id}
                                onChange={(productId) => setData('product_id', productId)}
                                className="mt-1"
                            />
                            <InputError message={errors.product_id} className="mt-2" />
                            {selectedProduct && (
                                <p className="mt-2 text-sm text-gray-500">
                                    Current cost: {Number(selectedProduct.current_cost ?? 0).toFixed(2)}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-6 md:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="cost" value="New Cost" />
                                <TextInput
                                    id="cost"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    value={data.cost}
                                    onChange={(event) => setData('cost', event.target.value)}
                                    className="mt-1 block w-full text-right"
                                    isFocused
                                />
                                <InputError message={errors.cost} className="mt-2" />
                            </div>

                            <div>
                                <InputLabel htmlFor="effective_date" value="Effective Date" />
                                <TextInput
                                    id="effective_date"
                                    type="date"
                                    value={data.effective_date}
                                    onChange={(event) => setData('effective_date', event.target.value)}
                                    className="mt-1 block w-full"
                                />
                                <InputError message={errors.effective_date} className="mt-2" />
                            </div>
                        </div>

                        <div>
                            <InputLabel htmlFor="remarks" value="Remarks" />
                            <textarea
                                id="remarks"
                                value={data.remarks}
                                onChange={(event) => setData('remarks', event.target.value)}
                                className="mt-1 block min-h-24 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                maxLength="255"
                            />
                            <InputError message={errors.remarks} className="mt-2" />
                        </div>

                        <div className="flex items-center justify-end gap-3">
                            <Link href={route('product-costs.index')}>
                                <SecondaryButton>Cancel</SecondaryButton>
                            </Link>
                            <PrimaryButton disabled={processing}>Post Override</PrimaryButton>
                        </div>
                    </form>

                    <Modal show={confirmingPost} onClose={() => setConfirmingPost(false)} maxWidth="md">
                        <div className="p-6">
                            <div className="text-xs font-bold uppercase tracking-wide text-blue-700">Confirm Cost Override</div>
                            <h3 className="mt-2 text-lg font-semibold text-gray-900">Post this cost override?</h3>
                            <p className="mt-1 text-sm text-gray-500">
                                This will create a manual cost history record and update the product current cost.
                            </p>
                            <div className="mt-5 space-y-3 rounded-md border border-gray-200 bg-gray-50 p-4 text-sm">
                                <div className="flex justify-between gap-3">
                                    <span className="text-gray-500">Product</span>
                                    <span className="font-semibold text-gray-900">{selectedProduct?.product_name || '-'}</span>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <span className="text-gray-500">Current Cost</span>
                                    <span className="font-semibold text-gray-900">{Number(selectedProduct?.current_cost || 0).toFixed(2)}</span>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <span className="text-gray-500">New Cost</span>
                                    <span className="font-semibold text-gray-900">{Number(data.cost || 0).toFixed(2)}</span>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <span className="text-gray-500">Effective Date</span>
                                    <span className="font-semibold text-gray-900">{formatDate(data.effective_date)}</span>
                                </div>
                            </div>
                            <div className="mt-6 flex justify-end gap-3">
                                <SecondaryButton type="button" onClick={() => setConfirmingPost(false)}>Review</SecondaryButton>
                                <PrimaryButton type="button" onClick={postCost} disabled={processing}>Confirm Override</PrimaryButton>
                            </div>
                        </div>
                    </Modal>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
