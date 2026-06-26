import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, router, useForm } from '@inertiajs/react';

export default function Index({ categories, filters, statuses }) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        status: filters.status ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        get(route('categories.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('categories.index'), {}, {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Categories
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Maintain product grouping for inventory, POS, and reports.
                        </p>
                    </div>
                    <Link href={route('categories.create')}>
                        <PrimaryButton>Add Category</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Categories" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="flex flex-col gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end"
                    >
                        <div className="flex-1">
                            <label className="block text-sm font-medium text-gray-700">
                                Search
                            </label>
                            <TextInput
                                value={data.search}
                                onChange={(event) => setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Code or name"
                            />
                        </div>

                        <div className="sm:w-48">
                            <label className="block text-sm font-medium text-gray-700">
                                Status
                            </label>
                            <select
                                value={data.status}
                                onChange={(event) => setData('status', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {statuses.map((status) => (
                                    <option key={status} value={status}>
                                        {status}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="flex gap-2">
                            <PrimaryButton disabled={processing}>Filter</PrimaryButton>
                            <SecondaryButton type="button" onClick={reset}>
                                Reset
                            </SecondaryButton>
                        </div>
                    </form>

                    <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Code
                                        </th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Name
                                        </th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Status
                                        </th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                            Remarks
                                        </th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {categories.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan="5"
                                                className="px-4 py-8 text-center text-sm text-gray-500"
                                            >
                                                No categories found.
                                            </td>
                                        </tr>
                                    )}

                                    {categories.data.map((category) => (
                                        <tr key={category.id}>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">
                                                {category.category_code}
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                {category.category_name}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                <span
                                                    className={
                                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium ' +
                                                        (category.status === 'Active'
                                                            ? 'bg-green-50 text-green-700'
                                                            : 'bg-gray-100 text-gray-600')
                                                    }
                                                >
                                                    {category.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-sm text-gray-600">
                                                {category.remarks || '-'}
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm">
                                                <Link
                                                    href={route('categories.edit', category.id)}
                                                    className="font-medium text-indigo-600 hover:text-indigo-800"
                                                >
                                                    Edit
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationFooter paginator={categories} label="categories" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
