import PrimaryButton from '@/Components/PrimaryButton';
import PaginationFooter from '@/Components/PaginationFooter';
import SecondaryButton from '@/Components/SecondaryButton';
import SortableHeader from '@/Components/SortableHeader';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

function Field({ label, children }) {
    return (
        <label className="block text-sm font-medium text-slate-700">
            {label}
            <div className="mt-1">{children}</div>
        </label>
    );
}

export default function Index({ faculty, filters, options }) {
    const { data, setData, get, processing } = useForm({
        search: filters.search || '',
        department_id: filters.department_id || '',
        status: filters.status || '',
    });
    const selectClass = 'w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500';

    const submit = (event) => {
        event.preventDefault();
        get(route('faculty.index'), { preserveScroll: true, preserveState: true });
    };

    const reset = () => router.get(route('faculty.index'), {}, { preserveScroll: true });

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-semibold">Faculty Management</h2>
                        <p className="text-sm text-slate-500">Maintain instructor profiles used by scheduling, attendance, and grade encoding.</p>
                    </div>
                    <Link href={route('faculty.create')}>
                        <PrimaryButton>Add Faculty</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Faculty" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 py-8">
                <form onSubmit={submit} className="sw-panel grid gap-3 p-4 md:grid-cols-4">
                    <Field label="Search">
                        <TextInput value={data.search} onChange={(event) => setData('search', event.target.value)} className="w-full" placeholder="Employee no., name, or email" />
                    </Field>
                    <Field label="Department">
                        <select value={data.department_id || ''} onChange={(event) => setData('department_id', event.target.value)} className={selectClass}>
                            <option value="">All departments</option>
                            {options.departments.map((department) => <option key={department.id} value={department.id}>{department.label}</option>)}
                        </select>
                    </Field>
                    <Field label="Status">
                        <select value={data.status || ''} onChange={(event) => setData('status', event.target.value)} className={selectClass}>
                            <option value="">All statuses</option>
                            {options.statuses.map((status) => <option key={status}>{status}</option>)}
                        </select>
                    </Field>
                    <div className="flex items-end gap-2">
                        <PrimaryButton disabled={processing}>Search</PrimaryButton>
                        <SecondaryButton type="button" onClick={reset}>Reset</SecondaryButton>
                    </div>
                </form>

                <div className="sw-panel overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="min-w-full">
                            <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <SortableHeader routeName="faculty.index" filters={filters} sort="name" currentSort={filters.sort} currentDirection={filters.direction}>Faculty</SortableHeader>
                                    <SortableHeader routeName="faculty.index" filters={filters} sort="employee_no" currentSort={filters.sort} currentDirection={filters.direction}>Employee No.</SortableHeader>
                                    <th className="p-3">Department</th>
                                    <th className="p-3">Contact</th>
                                    <SortableHeader routeName="faculty.index" filters={filters} sort="active_load" currentSort={filters.sort} currentDirection={filters.direction}>Active Load</SortableHeader>
                                    <SortableHeader routeName="faculty.index" filters={filters} sort="status" currentSort={filters.sort} currentDirection={filters.direction}>Status</SortableHeader>
                                    <th className="p-3"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {faculty.data.map((item) => (
                                    <tr key={item.id} className="border-t">
                                        <td className="p-3">
                                            <div className="font-bold text-slate-900">{item.full_name}</div>
                                            <div className="text-sm text-slate-500">{item.user ? `User: ${item.user}` : 'No linked user account'}</div>
                                        </td>
                                        <td className="p-3 text-sm">{item.employee_no}</td>
                                        <td className="p-3 text-sm">{item.department || '-'}</td>
                                        <td className="p-3 text-sm">
                                            <div>{item.email || '-'}</div>
                                            <div className="text-slate-500">{item.contact_no || '-'}</div>
                                        </td>
                                        <td className="p-3 text-sm">{item.active_schedule_count}</td>
                                        <td className="p-3 text-sm">{item.status}</td>
                                        <td className="p-3 text-right">
                                            <Link className="font-bold text-blue-700" href={route('faculty.edit', item.id)}>Edit</Link>
                                        </td>
                                    </tr>
                                ))}
                                {faculty.data.length === 0 && (
                                    <tr>
                                        <td colSpan="7" className="p-8 text-center text-slate-500">No faculty records found.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <PaginationFooter paginator={faculty} label="faculty records" />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
