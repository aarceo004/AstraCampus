import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import ProductSearchSelect from '@/Components/ProductSearchSelect';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { quantityInputProps } from '@/utils/quantityInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';

const emptyItem = () => ({
    product_id: '',
    quantity: '1',
});

export default function Form({ products, posSettings }) {
    const settings = {
        require_confirmation: true,
        allow_manual_line: true,
        auto_add_barcode: true,
        low_stock_threshold: 5,
        ...(posSettings ?? {}),
    };
    const [search, setSearch] = useState('');
    const [confirmingSale, setConfirmingSale] = useState(false);
    const { data, setData, post, processing, errors, setError, clearErrors, transform } = useForm({
        amount_paid: '',
        discount_type: 'none',
        discount_value: '',
        items: [],
    });

    const selectedProduct = (productId) =>
        products.find((product) => String(product.id) === String(productId));

    const money = (value) =>
        Number(value || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

    const quantity = (value) =>
        Number(value || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

    const lineTotal = (item) => {
        const product = selectedProduct(item.product_id);

        return Number(item.quantity || 0) * Number(product?.selling_price || 0);
    };

    const saleItems = data.items.filter((item) => item.product_id);
    const grossAmount = saleItems.reduce((sum, item) => sum + lineTotal(item), 0);
    const discountValue = Number(data.discount_value || 0);
    const discountAmount = data.discount_type === 'percent'
        ? Math.min(Math.max(discountValue, 0), 100) / 100 * grossAmount
        : data.discount_type === 'amount'
            ? Math.min(Math.max(discountValue, 0), grossAmount)
            : 0;
    const totalAmount = Math.max(grossAmount - discountAmount, 0);
    const totalItems = saleItems.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
    const changeAmount = Math.max(Number(data.amount_paid || 0) - totalAmount, 0);
    const balanceDue = Math.max(totalAmount - Number(data.amount_paid || 0), 0);

    const filteredProducts = useMemo(() => {
        const keyword = search.trim().toLowerCase();

        if (!keyword) {
            return products.slice(0, 12);
        }

        return products
            .filter((product) =>
                [
                    product.product_code,
                    product.barcode,
                    product.product_name,
                ]
                    .filter(Boolean)
                    .some((value) => String(value).toLowerCase().includes(keyword)),
            )
            .slice(0, 18);
    }, [products, search]);

    const lookupProduct = () => {
        const keyword = search.trim().toLowerCase();

        if (!keyword) {
            return null;
        }

        return products.find((product) => String(product.barcode || '').toLowerCase() === keyword)
            || products.find((product) => String(product.product_code || '').toLowerCase() === keyword)
            || null;
    };

    const updateItem = (index, field, value) => {
        const items = [...data.items];
        items[index] = { ...items[index], [field]: value };
        setData('items', items);
    };

    const addItem = () => {
        setData('items', [...data.items, emptyItem()]);
    };

    const addProductToCart = (product) => {
        clearErrors('items');

        const existingIndex = data.items.findIndex((item) => String(item.product_id) === String(product.id));

        if (existingIndex >= 0) {
            const currentQuantity = Number(data.items[existingIndex].quantity || 0);
            updateItem(existingIndex, 'quantity', String(currentQuantity + 1));
            return;
        }

        const emptyIndex = data.items.findIndex((item) => item.product_id === '');

        if (emptyIndex >= 0) {
            updateItem(emptyIndex, 'product_id', String(product.id));
            return;
        }

        setData('items', [...data.items, { product_id: String(product.id), quantity: '1' }]);
    };

    const submitLookup = () => {
        const product = lookupProduct();

        if (!product) {
            setError('items', 'Product not found. Scan a valid barcode or select an item from the lookup results.');
            return;
        }

        if (Number(product.current_stock || 0) <= 0) {
            setError('items', `${product.product_name} has no available stock.`);
            return;
        }

        addProductToCart(product);
        setSearch('');
    };

    const handleLookupKeyDown = (event) => {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();
        submitLookup();
    };

    const removeItem = (index) => {
        if (data.items.length === 1) {
            setData('items', []);
            return;
        }

        setData('items', data.items.filter((_, itemIndex) => itemIndex !== index));
    };

    const setTender = (amount) => {
        setData('amount_paid', Number(amount).toFixed(2));
    };

    const validateBeforeConfirmation = () => {
        if (saleItems.length === 0) {
            setError('items', 'Add at least one product to the cart before posting the sale.');
            return false;
        }

        if (data.discount_type === 'percent' && Number(data.discount_value || 0) > 100) {
            setError('discount_value', 'Percent discount must not exceed 100%.');
            return false;
        }

        if (data.discount_type === 'amount' && Number(data.discount_value || 0) > grossAmount) {
            setError('discount_value', 'Discount amount must not exceed gross sales.');
            return false;
        }

        if (balanceDue > 0) {
            setError('amount_paid', 'Amount paid must cover the amount due before posting the sale.');
            return false;
        }

        clearErrors('items', 'amount_paid', 'discount_value');
        return true;
    };

    const submit = (event) => {
        event.preventDefault();

        if (!validateBeforeConfirmation()) {
            return;
        }

        if (settings.require_confirmation) {
            setConfirmingSale(true);
            return;
        }

        postSale();
    };

    const postSale = () => {
        transform((formData) => ({
            ...formData,
            discount_type: formData.discount_type || 'none',
            discount_value: formData.discount_type === 'none' ? 0 : formData.discount_value,
            items: formData.items.filter((item) => item.product_id),
        }));

        post(route('sales.store'), {
            onError: () => setConfirmingSale(false),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            POS Terminal
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Search items, build cart, accept payment, then print receipt.
                        </p>
                    </div>
                    <Link href={route('sales.index')}>
                        <SecondaryButton>Sales History</SecondaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="POS Terminal" />

            <div className="py-6">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <form onSubmit={submit} className="grid gap-5 xl:grid-cols-[360px_minmax(0,1fr)_360px]">
                        <section className="rounded-md border border-slate-200 bg-white shadow-storewise">
                            <div className="border-b border-slate-100 p-4">
                                <div className="text-xs font-bold uppercase tracking-wide text-blue-700">Product Lookup</div>
                                <TextInput
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    onKeyDown={handleLookupKeyDown}
                                    className="mt-3 block w-full"
                                    placeholder="Scan barcode or search item"
                                    autoFocus
                                />
                            </div>

                            <div className="grid max-h-[660px] gap-3 overflow-y-auto p-4 sm:grid-cols-2 xl:grid-cols-1">
                                {filteredProducts.length === 0 && (
                                    <div className="rounded-md border border-dashed border-slate-200 p-6 text-center text-sm text-slate-500">
                                        No products found.
                                    </div>
                                )}

                                {filteredProducts.map((product) => {
                                    const stock = Number(product.current_stock || 0);

                                    return (
                                        <button
                                            type="button"
                                            key={product.id}
                                            onClick={() => addProductToCart(product)}
                                            disabled={stock <= 0}
                                            className="rounded-md border border-slate-200 bg-white p-3 text-left shadow-sm transition hover:border-blue-200 hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <div className="truncate text-sm font-bold text-slate-900">{product.product_code}</div>
                                                    <div className="mt-1 line-clamp-2 text-xs text-slate-500">{product.product_name}</div>
                                                </div>
                                                <div className="text-right text-sm font-bold text-blue-700">{money(product.selling_price)}</div>
                                            </div>
                                            <div className="mt-3 flex items-center justify-between text-xs">
                                                <span className={stock <= 0 ? 'font-semibold text-red-600' : stock <= Number(settings.low_stock_threshold || 0) ? 'font-semibold text-amber-600' : 'text-slate-500'}>
                                                    Stock: {quantity(product.current_stock)} {product.uom}
                                                </span>
                                                <span className="font-semibold text-slate-500">{product.barcode || 'No barcode'}</span>
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        </section>

                        <section className="rounded-md border border-slate-200 bg-white shadow-storewise">
                            <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div className="text-xs font-bold uppercase tracking-wide text-blue-700">Current Cart</div>
                                    <div className="mt-1 text-sm text-slate-500">{saleItems.length} line(s), {quantity(totalItems)} unit(s)</div>
                                </div>
                                {settings.allow_manual_line && (
                                    <SecondaryButton type="button" onClick={addItem}>Manual Line</SecondaryButton>
                                )}
                            </div>

                            <div className="max-h-[660px] overflow-y-auto p-4">
                                <div className="space-y-3">
                                    {data.items.length === 0 && (
                                        <div className="rounded-md border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500">
                                            Search or scan a product to add it to the cart.
                                        </div>
                                    )}

                                    {data.items.map((item, index) => {
                                        const product = selectedProduct(item.product_id);

                                        return (
                                            <div key={index} className="rounded-md border border-slate-200 bg-slate-50 p-3">
                                                <div className="grid gap-3 lg:grid-cols-[1fr_110px_104px]">
                                                    <div>
                                                        <label className="text-xs font-bold uppercase tracking-wide text-slate-500">Item</label>
                                                        <ProductSearchSelect
                                                            products={products}
                                                            value={item.product_id}
                                                            onChange={(productId) => updateItem(index, 'product_id', productId)}
                                                            className="mt-1"
                                                        />
                                                        <InputError message={errors[`items.${index}.product_id`]} className="mt-2" />
                                                    </div>

                                                    <div>
                                                        <label className="text-xs font-bold uppercase tracking-wide text-slate-500">Qty</label>
                                                        <TextInput
                                                            type="number"
                                                            min="0.001"
                                                            value={item.quantity}
                                                            onChange={(event) => updateItem(index, 'quantity', event.target.value)}
                                                            {...quantityInputProps(item.quantity, (value) => updateItem(index, 'quantity', value))}
                                                            className="mt-1 block w-full text-right"
                                                        />
                                                        <InputError message={errors[`items.${index}.quantity`]} className="mt-2 text-left" />
                                                    </div>

                                                    <div className="flex flex-col justify-between gap-2">
                                                        <div>
                                                            <div className="text-xs font-bold uppercase tracking-wide text-slate-500">Line Total</div>
                                                            <div className="mt-2 text-right text-lg font-bold text-slate-900">{money(lineTotal(item))}</div>
                                                        </div>
                                                        <button
                                                            type="button"
                                                            onClick={() => removeItem(index)}
                                                            className="text-right text-xs font-bold uppercase tracking-wide text-red-600 hover:text-red-800"
                                                        >
                                                            Remove
                                                        </button>
                                                    </div>
                                                </div>

                                                {product && (
                                                    <div className="mt-3 grid gap-2 border-t border-slate-200 pt-3 text-xs text-slate-600 sm:grid-cols-3">
                                                        <div>Price: <span className="font-semibold text-slate-900">{money(product.selling_price)}</span></div>
                                                        <div>Stock: <span className="font-semibold text-slate-900">{quantity(product.current_stock)} {product.uom}</span></div>
                                                        <div>Code: <span className="font-semibold text-slate-900">{product.barcode || product.product_code}</span></div>
                                                    </div>
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                                <InputError message={errors.items} className="mt-4" />
                            </div>
                        </section>

                        <aside className="space-y-5">
                            <section className="overflow-hidden rounded-md border border-slate-200 bg-slate-950 text-white shadow-storewise">
                                <div className="border-b border-white/10 p-5">
                                    <div className="text-xs font-bold uppercase tracking-wide text-blue-200">Amount Due</div>
                                    <div className="mt-2 text-right text-5xl font-black tracking-tight">{money(totalAmount)}</div>
                                    {discountAmount > 0 && (
                                        <div className="mt-2 text-right text-sm font-semibold text-green-300">
                                            Discount: -{money(discountAmount)}
                                        </div>
                                    )}
                                </div>
                                <div className="grid grid-cols-2 gap-px bg-white/10 text-sm">
                                    <div className="bg-slate-900 p-4">
                                        <div className="text-xs uppercase tracking-wide text-slate-400">Paid</div>
                                        <div className="mt-1 text-2xl font-bold">{money(data.amount_paid)}</div>
                                    </div>
                                    <div className="bg-slate-900 p-4">
                                        <div className="text-xs uppercase tracking-wide text-slate-400">Change</div>
                                        <div className="mt-1 text-2xl font-bold text-green-300">{money(changeAmount)}</div>
                                    </div>
                                </div>
                            </section>

                            <section className="rounded-md border border-slate-200 bg-white p-4 shadow-storewise">
                                <div className="text-xs font-bold uppercase tracking-wide text-blue-700">Discount</div>
                                <div className="mt-3 grid grid-cols-[1fr_120px] gap-2">
                                    <select
                                        value={data.discount_type}
                                        onChange={(event) => {
                                            setData({
                                                ...data,
                                                discount_type: event.target.value,
                                                discount_value: event.target.value === 'none' ? '' : data.discount_value,
                                            });
                                            clearErrors('discount_value');
                                        }}
                                        className="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option value="none">No discount</option>
                                        <option value="amount">Amount</option>
                                        <option value="percent">Percent</option>
                                    </select>
                                    <TextInput
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max={data.discount_type === 'percent' ? '100' : undefined}
                                        value={data.discount_value}
                                        onChange={(event) => setData('discount_value', event.target.value)}
                                        disabled={data.discount_type === 'none'}
                                        className="block w-full text-right"
                                        placeholder={data.discount_type === 'percent' ? '0%' : '0.00'}
                                    />
                                </div>
                                <InputError message={errors.discount_value} className="mt-2" />
                                <div className="mt-3 rounded-md border border-slate-200 bg-slate-50 p-3 text-sm">
                                    <div className="flex justify-between">
                                        <span className="text-slate-500">Gross</span>
                                        <span className="font-semibold text-slate-900">{money(grossAmount)}</span>
                                    </div>
                                    <div className="mt-1 flex justify-between">
                                        <span className="text-slate-500">Discount</span>
                                        <span className="font-semibold text-green-700">-{money(discountAmount)}</span>
                                    </div>
                                </div>
                            </section>

                            <section className="rounded-md border border-slate-200 bg-white p-4 shadow-storewise">
                                <div className="text-xs font-bold uppercase tracking-wide text-blue-700">Payment</div>
                                <TextInput
                                    id="amount_paid"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={data.amount_paid}
                                    onChange={(event) => setData('amount_paid', event.target.value)}
                                    className="mt-3 block w-full text-right text-2xl font-bold"
                                    placeholder="0.00"
                                />
                                <InputError message={errors.amount_paid} className="mt-2" />

                                <div className="mt-4 grid grid-cols-3 gap-2">
                                    {[100, 200, 500, 1000].map((amount) => (
                                        <button
                                            key={amount}
                                            type="button"
                                            onClick={() => setTender(amount)}
                                            className="rounded-md border border-slate-200 bg-slate-50 px-3 py-3 text-sm font-bold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-800"
                                        >
                                            {amount}
                                        </button>
                                    ))}
                                    <button
                                        type="button"
                                        onClick={() => setTender(totalAmount)}
                                        className="rounded-md border border-green-200 bg-green-50 px-3 py-3 text-sm font-bold text-green-700 transition hover:bg-green-100"
                                    >
                                        Exact
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setTender(0)}
                                        className="rounded-md border border-red-200 bg-red-50 px-3 py-3 text-sm font-bold text-red-700 transition hover:bg-red-100"
                                    >
                                        Clear
                                    </button>
                                </div>

                                <div className="mt-4 rounded-md border border-slate-200 bg-slate-50 p-3">
                                    <div className="flex justify-between text-sm">
                                        <span className="text-slate-500">Balance Due</span>
                                        <span className={balanceDue > 0 ? 'font-bold text-red-600' : 'font-bold text-green-700'}>{money(balanceDue)}</span>
                                    </div>
                                </div>
                            </section>

                            <section className="rounded-md border border-slate-200 bg-white p-4 shadow-storewise">
                                <div className="mb-3 text-xs font-bold uppercase tracking-wide text-blue-700">Receipt Preview</div>
                                <div className="space-y-2 border-y border-dashed border-slate-300 py-3">
                                    {saleItems.length === 0 && (
                                        <div className="py-6 text-center text-sm text-slate-500">Cart is empty.</div>
                                    )}
                                    {saleItems.map((item, index) => {
                                        const product = selectedProduct(item.product_id);

                                        return (
                                            <div key={`${item.product_id}-${index}`} className="text-sm">
                                                <div className="flex justify-between gap-3">
                                                    <span className="truncate font-semibold text-slate-800">{product?.product_name}</span>
                                                    <span className="font-semibold text-slate-900">{money(lineTotal(item))}</span>
                                                </div>
                                                <div className="text-xs text-slate-500">{quantity(item.quantity)} x {money(product?.selling_price)}</div>
                                            </div>
                                        );
                                    })}
                                </div>
                                {saleItems.length > 0 && discountAmount > 0 && (
                                    <div className="space-y-1 border-b border-dashed border-slate-300 py-3 text-sm">
                                        <div className="flex justify-between gap-3">
                                            <span className="text-slate-500">Gross</span>
                                            <span className="font-semibold text-slate-900">{money(grossAmount)}</span>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <span className="text-slate-500">Discount</span>
                                            <span className="font-semibold text-green-700">-{money(discountAmount)}</span>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <span className="font-semibold text-slate-800">Net Total</span>
                                            <span className="font-bold text-slate-900">{money(totalAmount)}</span>
                                        </div>
                                    </div>
                                )}
                            </section>

                            <div className="flex gap-3">
                                <Link href={route('sales.index')} className="flex-1">
                                    <SecondaryButton className="w-full">Cancel</SecondaryButton>
                                </Link>
                                <PrimaryButton className="flex-1" disabled={processing}>
                                    Post Sale
                                </PrimaryButton>
                            </div>
                        </aside>
                    </form>

                    <Modal show={confirmingSale} onClose={() => setConfirmingSale(false)} maxWidth="lg">
                        <div className="p-6">
                            <div className="text-xs font-bold uppercase tracking-wide text-blue-700">
                                Confirm Sale
                            </div>
                            <h3 className="mt-2 text-lg font-semibold text-slate-900">
                                Post this POS transaction?
                            </h3>
                            <p className="mt-1 text-sm text-slate-500">
                                Review the payment and cart summary before creating the sale and inventory movements.
                            </p>

                            <div className="mt-5 grid gap-3 sm:grid-cols-2">
                                <div className="rounded-md border border-slate-200 bg-slate-50 p-4">
                                    <div className="text-xs font-bold uppercase tracking-wide text-slate-500">Lines / Units</div>
                                    <div className="mt-1 text-xl font-bold text-slate-900">
                                        {saleItems.length} / {quantity(totalItems)}
                                    </div>
                                </div>
                                <div className="rounded-md border border-slate-200 bg-slate-50 p-4">
                                    <div className="text-xs font-bold uppercase tracking-wide text-slate-500">Gross / Discount</div>
                                    <div className="mt-1 text-xl font-bold text-slate-900">{money(grossAmount)} / -{money(discountAmount)}</div>
                                </div>
                                <div className="rounded-md border border-slate-200 bg-slate-50 p-4">
                                    <div className="text-xs font-bold uppercase tracking-wide text-slate-500">Amount Paid</div>
                                    <div className="mt-1 text-xl font-bold text-slate-900">{money(data.amount_paid)}</div>
                                </div>
                                <div className="rounded-md border border-green-200 bg-green-50 p-4">
                                    <div className="text-xs font-bold uppercase tracking-wide text-green-700">Net Due / Change</div>
                                    <div className="mt-1 text-xl font-bold text-green-800">{money(totalAmount)} / {money(changeAmount)}</div>
                                </div>
                            </div>

                            <div className="mt-5 max-h-56 overflow-y-auto rounded-md border border-slate-200">
                                {saleItems.map((item, index) => {
                                    const product = selectedProduct(item.product_id);

                                    return (
                                        <div
                                            key={`${item.product_id}-${index}`}
                                            className="grid grid-cols-[1fr_auto] gap-3 border-b border-slate-100 px-4 py-3 last:border-b-0"
                                        >
                                            <div className="min-w-0">
                                                <div className="truncate text-sm font-semibold text-slate-900">
                                                    {product?.product_name}
                                                </div>
                                                <div className="text-xs text-slate-500">
                                                    {product?.product_code} | {quantity(item.quantity)} x {money(product?.selling_price)}
                                                </div>
                                            </div>
                                            <div className="text-right text-sm font-bold text-slate-900">
                                                {money(lineTotal(item))}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            <div className="mt-6 flex justify-end gap-3">
                                <SecondaryButton type="button" onClick={() => setConfirmingSale(false)}>
                                    Review Cart
                                </SecondaryButton>
                                <PrimaryButton type="button" onClick={postSale} disabled={processing}>
                                    Confirm Post
                                </PrimaryButton>
                            </div>
                        </div>
                    </Modal>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
