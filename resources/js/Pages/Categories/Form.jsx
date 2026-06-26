import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Form({ category, statuses }) {
    const isEditing = Boolean(category);
    const { data, setData, post, put, processing, errors } = useForm({
        category_code: category?.category_code ?? '',
        category_name: category?.category_name ?? '',
        status: category?.status ?? 'Active',
        remarks: category?.remarks ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        if (isEditing) {
            put(route('categories.update', category.id));
            return;
        }

        post(route('categories.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {isEditing ? 'Edit Category' : 'Add Category'}
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Category codes must be unique and are used for product grouping.
                    </p>
                </div>
            }
        >
            <Head title={isEditing ? 'Edit Category' : 'Add Category'} />

            <div className="py-8">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-6 rounded-md border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <div>
                            <InputLabel htmlFor="category_code" value="Category Code" />
                            <TextInput
                                id="category_code"
                                value={data.category_code}
                                onChange={(event) => setData('category_code', event.target.value.toUpperCase())}
                                className="mt-1 block w-full"
                                maxLength="30"
                                isFocused={!isEditing}
                            />
                            <InputError message={errors.category_code} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="category_name" value="Category Name" />
                            <TextInput
                                id="category_name"
                                value={data.category_name}
                                onChange={(event) => setData('category_name', event.target.value)}
                                className="mt-1 block w-full"
                                maxLength="100"
                            />
                            <InputError message={errors.category_name} className="mt-2" />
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
                            <Link href={route('categories.index')}>
                                <SecondaryButton>Cancel</SecondaryButton>
                            </Link>
                            <PrimaryButton disabled={processing}>
                                {isEditing ? 'Update' : 'Save'}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
