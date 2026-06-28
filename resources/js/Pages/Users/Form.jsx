import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Form({ managedUser, roles, statuses, portalOptions = { students: [], guardians: [] }, portalLink = {} }) {
    const isEditing = Boolean(managedUser);
    const { data, setData, post, put, processing, errors } = useForm({
        name: managedUser?.name ?? '',
        email: managedUser?.email ?? '',
        username: managedUser?.username ?? '',
        full_name: managedUser?.full_name ?? '',
        role: managedUser?.role ?? 'Cashier',
        status: managedUser?.status ?? 'Active',
        student_id: portalLink.student_id ?? '',
        guardian_id: portalLink.guardian_id ?? '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event) => {
        event.preventDefault();

        if (isEditing) {
            put(route('users.update', managedUser.id));
            return;
        }

        post(route('users.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {isEditing ? 'Edit User' : 'Add User'}
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Assign simple Version 1 access using role and status.
                    </p>
                </div>
            }
        >
            <Head title={isEditing ? 'Edit User' : 'Add User'} />

            <div className="py-8">
                <div className="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <form onSubmit={submit} className="space-y-6 rounded-md border border-gray-200 bg-white p-6 shadow-sm">
                        <div className="grid gap-6 md:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="name" value="Display Name" />
                                <TextInput
                                    id="name"
                                    value={data.name}
                                    onChange={(event) => setData('name', event.target.value)}
                                    className="mt-1 block w-full"
                                    maxLength="255"
                                    isFocused={!isEditing}
                                />
                                <InputError message={errors.name} className="mt-2" />
                            </div>
                            <div>
                                <InputLabel htmlFor="email" value="Email" />
                                <TextInput
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(event) => setData('email', event.target.value)}
                                    className="mt-1 block w-full"
                                    maxLength="255"
                                />
                                <InputError message={errors.email} className="mt-2" />
                            </div>
                        </div>

                        <div className="grid gap-6 md:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="username" value="Username" />
                                <TextInput
                                    id="username"
                                    value={data.username}
                                    onChange={(event) => setData('username', event.target.value)}
                                    className="mt-1 block w-full"
                                    maxLength="50"
                                />
                                <InputError message={errors.username} className="mt-2" />
                            </div>
                            <div>
                                <InputLabel htmlFor="full_name" value="Full Name" />
                                <TextInput
                                    id="full_name"
                                    value={data.full_name}
                                    onChange={(event) => setData('full_name', event.target.value)}
                                    className="mt-1 block w-full"
                                    maxLength="100"
                                />
                                <InputError message={errors.full_name} className="mt-2" />
                            </div>
                        </div>

                        <div className="grid gap-6 md:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="role" value="Role" />
                                <select
                                    id="role"
                                    value={data.role}
                                    onChange={(event) => {
                                        const role = event.target.value;
                                        setData({
                                            ...data,
                                            role,
                                            student_id: role === 'Student' ? data.student_id : '',
                                            guardian_id: role === 'Parent' ? data.guardian_id : '',
                                        });
                                    }}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    {roles.map((role) => (
                                        <option key={role} value={role}>{role}</option>
                                    ))}
                                </select>
                                <InputError message={errors.role} className="mt-2" />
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
                                        <option key={status} value={status}>{status}</option>
                                    ))}
                                </select>
                                <InputError message={errors.status} className="mt-2" />
                            </div>
                        </div>

                        {(data.role === 'Student' || data.role === 'Parent') && (
                            <div className="rounded-md border border-blue-100 bg-blue-50/60 p-4">
                                <div className="text-sm font-bold text-blue-900">Portal Link</div>
                                <p className="mt-1 text-sm text-blue-700">
                                    Link this login account to the matching student or guardian record so the portal can show live data.
                                </p>

                                {data.role === 'Student' && (
                                    <div className="mt-4">
                                        <InputLabel htmlFor="student_id" value="Linked Student Record" />
                                        <select
                                            id="student_id"
                                            value={data.student_id}
                                            onChange={(event) => setData('student_id', event.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Select student</option>
                                            {portalOptions.students.map((student) => (
                                                <option key={student.id} value={student.id}>{student.label}</option>
                                            ))}
                                        </select>
                                        <InputError message={errors.student_id} className="mt-2" />
                                    </div>
                                )}

                                {data.role === 'Parent' && (
                                    <div className="mt-4">
                                        <InputLabel htmlFor="guardian_id" value="Linked Guardian Record" />
                                        <select
                                            id="guardian_id"
                                            value={data.guardian_id}
                                            onChange={(event) => setData('guardian_id', event.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Select guardian</option>
                                            {portalOptions.guardians.map((guardian) => (
                                                <option key={guardian.id} value={guardian.id}>{guardian.label}</option>
                                            ))}
                                        </select>
                                        <InputError message={errors.guardian_id} className="mt-2" />
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="grid gap-6 md:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="password" value={isEditing ? 'New Password' : 'Password'} />
                                <TextInput
                                    id="password"
                                    type="password"
                                    value={data.password}
                                    onChange={(event) => setData('password', event.target.value)}
                                    className="mt-1 block w-full"
                                />
                                <InputError message={errors.password} className="mt-2" />
                            </div>
                            <div>
                                <InputLabel htmlFor="password_confirmation" value="Confirm Password" />
                                <TextInput
                                    id="password_confirmation"
                                    type="password"
                                    value={data.password_confirmation}
                                    onChange={(event) => setData('password_confirmation', event.target.value)}
                                    className="mt-1 block w-full"
                                />
                                <InputError message={errors.password_confirmation} className="mt-2" />
                            </div>
                        </div>

                        <div className="flex items-center justify-end gap-3">
                            <Link href={route('users.index')}>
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
