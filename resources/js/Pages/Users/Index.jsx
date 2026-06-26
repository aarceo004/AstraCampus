import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, router, useForm } from '@inertiajs/react';

export default function Index({ users, filters, roles, statuses }) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        role: filters.role ?? '',
        status: filters.status ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        get(route('users.index'), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const reset = () => {
        router.get(route('users.index'), {}, {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            User Management
                        </h2>
                        <p className="mt-1 text-sm text-gray-500">
                            Maintain user roles and account status for system access.
                        </p>
                    </div>
                    <Link href={route('users.create')}>
                        <PrimaryButton>Add User</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="User Management" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="grid gap-3 rounded-md border border-gray-200 bg-white p-4 shadow-sm md:grid-cols-[1fr_180px_160px_auto]"
                    >
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Search</label>
                            <TextInput
                                value={data.search}
                                onChange={(event) => setData('search', event.target.value)}
                                className="mt-1 block w-full"
                                placeholder="Name, email, username"
                            />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Role</label>
                            <select
                                value={data.role}
                                onChange={(event) => setData('role', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {roles.map((role) => (
                                    <option key={role} value={role}>{role}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700">Status</label>
                            <select
                                value={data.status}
                                onChange={(event) => setData('status', event.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All</option>
                                {statuses.map((status) => (
                                    <option key={status} value={status}>{status}</option>
                                ))}
                            </select>
                        </div>
                        <div className="flex items-end gap-2">
                            <PrimaryButton disabled={processing}>Filter</PrimaryButton>
                            <SecondaryButton type="button" onClick={reset}>Reset</SecondaryButton>
                        </div>
                    </form>

                    <div className="overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">User</th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Email</th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Role</th>
                                        <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                                        <th className="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 bg-white">
                                    {users.data.length === 0 && (
                                        <tr>
                                            <td colSpan="5" className="px-4 py-8 text-center text-sm text-gray-500">
                                                No users found.
                                            </td>
                                        </tr>
                                    )}

                                    {users.data.map((managedUser) => (
                                        <tr key={managedUser.id}>
                                            <td className="px-4 py-3 text-sm text-gray-700">
                                                <div className="font-medium text-gray-900">{managedUser.name}</div>
                                                <div className="text-xs text-gray-500">{managedUser.username || managedUser.full_name || '-'}</div>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{managedUser.email}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{managedUser.role}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                <span
                                                    className={
                                                        'inline-flex rounded-full px-2 py-1 text-xs font-medium ' +
                                                        (managedUser.status === 'Active'
                                                            ? 'bg-green-50 text-green-700'
                                                            : 'bg-gray-100 text-gray-600')
                                                    }
                                                >
                                                    {managedUser.status}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right text-sm">
                                                <Link
                                                    href={route('users.edit', managedUser.id)}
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

                        <PaginationFooter paginator={users} label="users" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
