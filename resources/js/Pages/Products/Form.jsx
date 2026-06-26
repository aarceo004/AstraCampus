import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Form({ product, categories, statuses }) {
    const isEditing = Boolean(product);
    const [categoryOptions, setCategoryOptions] = useState(categories);
    const [showCategoryModal, setShowCategoryModal] = useState(false);
    const [categoryProcessing, setCategoryProcessing] = useState(false);
    const [categoryErrors, setCategoryErrors] = useState({});
    const [categoryMessage, setCategoryMessage] = useState('');
    const [quickCategory, setQuickCategory] = useState({
        category_code: '',
        category_name: '',
        status: 'Active',
        remarks: '',
    });
    const { data, setData, post, put, processing, errors } = useForm({
        product_code: product?.product_code ?? '',
        barcode: product?.barcode ?? '',
        product_name: product?.product_name ?? '',
        category_id: product?.category_id ?? '',
        uom: product?.uom ?? 'PCS',
        selling_price: product?.selling_price ?? '0.00',
        current_cost: product?.current_cost ?? '0.00',
        status: product?.status ?? 'Active',
    });

    const submit = (event) => {
        event.preventDefault();

        if (isEditing) {
            put(route('products.update', product.id));
            return;
        }

        post(route('products.store'));
    };

    const openCategoryModal = () => {
        setCategoryErrors({});
        setCategoryMessage('');
        setShowCategoryModal(true);
    };

    const closeCategoryModal = () => {
        if (!categoryProcessing) {
            setShowCategoryModal(false);
        }
    };

    const submitQuickCategory = async (event) => {
        event.preventDefault();
        setCategoryProcessing(true);
        setCategoryErrors({});
        setCategoryMessage('');

        try {
            const response = await window.axios.post(route('categories.quick-store'), quickCategory);
            const category = response.data.category;
            setCategoryOptions((options) => [...options, category].sort((a, b) => a.category_code.localeCompare(b.category_code)));
            setData('category_id', String(category.id));
            setQuickCategory({
                category_code: '',
                category_name: '',
                status: 'Active',
                remarks: '',
            });
            setShowCategoryModal(false);
            setCategoryMessage(`${category.category_code} added and selected.`);
        } catch (error) {
            if (error.response?.status === 422) {
                setCategoryErrors(error.response.data.errors ?? {});
            }
        } finally {
            setCategoryProcessing(false);
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {isEditing ? 'Edit Product' : 'Add Product'}
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Product master records drive receiving, stock movement, and POS sales.
                    </p>
                </div>
            }
        >
            <Head title={isEditing ? 'Edit Product' : 'Add Product'} />

            <div className="py-8">
                <div className="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-6 rounded-md border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <div className="grid gap-6 md:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="product_code" value="Product Code" />
                                <TextInput
                                    id="product_code"
                                    value={data.product_code}
                                    onChange={(event) => setData('product_code', event.target.value.toUpperCase())}
                                    className="mt-1 block w-full"
                                    maxLength="30"
                                    isFocused={!isEditing}
                                />
                                <InputError message={errors.product_code} className="mt-2" />
                            </div>

                            <div>
                                <InputLabel htmlFor="barcode" value="Barcode" />
                                <TextInput
                                    id="barcode"
                                    value={data.barcode}
                                    onChange={(event) => setData('barcode', event.target.value)}
                                    className="mt-1 block w-full"
                                    maxLength="50"
                                />
                                <InputError message={errors.barcode} className="mt-2" />
                            </div>
                        </div>

                        <div>
                            <InputLabel htmlFor="product_name" value="Product Name" />
                            <TextInput
                                id="product_name"
                                value={data.product_name}
                                onChange={(event) => setData('product_name', event.target.value)}
                                className="mt-1 block w-full"
                                maxLength="150"
                            />
                            <InputError message={errors.product_name} className="mt-2" />
                        </div>

                        <div className="grid gap-6 md:grid-cols-2">
                            <div>
                                <div className="flex items-center justify-between gap-3">
                                    <InputLabel htmlFor="category_id" value="Category" />
                                    <button
                                        type="button"
                                        onClick={openCategoryModal}
                                        className="text-xs font-semibold uppercase tracking-wide text-blue-700 hover:text-blue-900"
                                    >
                                        Add Category
                                    </button>
                                </div>
                                <select
                                    id="category_id"
                                    value={data.category_id}
                                    onChange={(event) => setData('category_id', event.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Select category</option>
                                    {categoryOptions.map((category) => (
                                        <option key={category.id} value={category.id}>
                                            {category.category_code} - {category.category_name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.category_id} className="mt-2" />
                                {categoryMessage && (
                                    <p className="mt-2 text-sm font-medium text-green-700">{categoryMessage}</p>
                                )}
                            </div>

                            <div>
                                <InputLabel htmlFor="uom" value="Unit of Measure" />
                                <TextInput
                                    id="uom"
                                    value={data.uom}
                                    onChange={(event) => setData('uom', event.target.value.toUpperCase())}
                                    className="mt-1 block w-full"
                                    maxLength="20"
                                />
                                <InputError message={errors.uom} className="mt-2" />
                            </div>
                        </div>

                        <div className="grid gap-6 md:grid-cols-3">
                            <div>
                                <InputLabel htmlFor="selling_price" value="Selling Price" />
                                <TextInput
                                    id="selling_price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={data.selling_price}
                                    onChange={(event) => setData('selling_price', event.target.value)}
                                    className="mt-1 block w-full text-right"
                                />
                                <InputError message={errors.selling_price} className="mt-2" />
                            </div>

                            <div>
                                <InputLabel htmlFor="current_cost" value="Current Cost" />
                                <TextInput
                                    id="current_cost"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={data.current_cost}
                                    onChange={(event) => setData('current_cost', event.target.value)}
                                    className="mt-1 block w-full text-right"
                                />
                                <InputError message={errors.current_cost} className="mt-2" />
                            </div>

                            <div>
                                <InputLabel htmlFor="status" value="Status" />
                                <select
                                    id="status"
                                    value={data.status}
                                    onChange={(event) => setData('status', event.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    {statuses.map((status) => (
                                        <option key={status} value={status}>
                                            {status}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.status} className="mt-2" />
                            </div>
                        </div>

                        <div className="flex items-center justify-end gap-3">
                            <Link href={route('products.index')}>
                                <SecondaryButton>Cancel</SecondaryButton>
                            </Link>
                            <PrimaryButton disabled={processing}>
                                {isEditing ? 'Update' : 'Save'}
                            </PrimaryButton>
                        </div>
                    </form>

                    <Modal show={showCategoryModal} onClose={closeCategoryModal} maxWidth="lg">
                        <form onSubmit={submitQuickCategory} className="space-y-5 p-6">
                            <div>
                                <h3 className="text-lg font-semibold text-gray-900">Add Category</h3>
                                <p className="mt-1 text-sm text-gray-500">
                                    Create an active category and use it on this product.
                                </p>
                            </div>

                            <div className="grid gap-5 md:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="quick_category_code" value="Category Code" />
                                    <TextInput
                                        id="quick_category_code"
                                        value={quickCategory.category_code}
                                        onChange={(event) => setQuickCategory((value) => ({
                                            ...value,
                                            category_code: event.target.value.toUpperCase(),
                                        }))}
                                        className="mt-1 block w-full"
                                        maxLength="30"
                                        isFocused
                                    />
                                    <InputError message={categoryErrors.category_code?.[0]} className="mt-2" />
                                </div>

                                <div>
                                    <InputLabel htmlFor="quick_category_name" value="Category Name" />
                                    <TextInput
                                        id="quick_category_name"
                                        value={quickCategory.category_name}
                                        onChange={(event) => setQuickCategory((value) => ({
                                            ...value,
                                            category_name: event.target.value,
                                        }))}
                                        className="mt-1 block w-full"
                                        maxLength="100"
                                    />
                                    <InputError message={categoryErrors.category_name?.[0]} className="mt-2" />
                                </div>
                            </div>

                            <div>
                                <InputLabel htmlFor="quick_category_remarks" value="Remarks" />
                                <textarea
                                    id="quick_category_remarks"
                                    value={quickCategory.remarks}
                                    onChange={(event) => setQuickCategory((value) => ({
                                        ...value,
                                        remarks: event.target.value,
                                    }))}
                                    className="mt-1 block min-h-24 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    maxLength="255"
                                />
                                <InputError message={categoryErrors.remarks?.[0]} className="mt-2" />
                            </div>

                            <div className="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
                                <SecondaryButton type="button" onClick={closeCategoryModal} disabled={categoryProcessing}>
                                    Cancel
                                </SecondaryButton>
                                <PrimaryButton disabled={categoryProcessing}>
                                    {categoryProcessing ? 'Saving...' : 'Save Category'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </Modal>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
