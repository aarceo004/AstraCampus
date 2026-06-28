import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

function Field({ label, error, children }) {
    return (
        <div>
            <InputLabel value={label} />
            <div className="mt-1">{children}</div>
            <InputError message={error} className="mt-1" />
        </div>
    );
}

function SelectField({ label, name, data, setData, errors, children }) {
    return (
        <Field label={label} error={errors[name]}>
            <select value={data[name] || ''} onChange={(event) => setData(name, event.target.value)} className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                {children}
            </select>
        </Field>
    );
}

export default function Form({ faculty, options, schedule_load = [] }) {
    const edit = !!faculty;
    const { data, setData, post, patch, processing, errors } = useForm({
        employee_no: faculty?.employee_no || '',
        first_name: faculty?.first_name || '',
        middle_name: faculty?.middle_name || '',
        last_name: faculty?.last_name || '',
        department_id: faculty?.department_id || '',
        email: faculty?.email || '',
        contact_no: faculty?.contact_no || '',
        user_id: faculty?.user_id || '',
        status: faculty?.status || 'Active',
    });

    const submit = (event) => {
        event.preventDefault();
        if (edit) {
            patch(route('faculty.update', faculty.id));
            return;
        }
        post(route('faculty.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">{edit ? 'Edit Faculty' : 'New Faculty'}</h2>
                    <p className="text-sm text-slate-500">Maintain official instructor records used by class schedules and academic operations.</p>
                </div>
            }
        >
            <Head title={edit ? 'Edit Faculty' : 'New Faculty'} />
            <form onSubmit={submit} className="mx-auto max-w-5xl space-y-5 px-4 py-8">
                <section className="sw-panel p-5">
                    <h3 className="mb-4 text-base font-bold text-slate-900">Faculty Profile</h3>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field label="Employee No." error={errors.employee_no}>
                            <TextInput value={data.employee_no} onChange={(event) => setData('employee_no', event.target.value)} className="w-full" />
                        </Field>
                        <SelectField label="Department" name="department_id" data={data} setData={setData} errors={errors}>
                            <option value="">No department</option>
                            {options.departments.map((department) => <option key={department.id} value={department.id}>{department.label}</option>)}
                        </SelectField>
                        <Field label="First Name" error={errors.first_name}>
                            <TextInput value={data.first_name} onChange={(event) => setData('first_name', event.target.value)} className="w-full" />
                        </Field>
                        <Field label="Middle Name" error={errors.middle_name}>
                            <TextInput value={data.middle_name} onChange={(event) => setData('middle_name', event.target.value)} className="w-full" />
                        </Field>
                        <Field label="Last Name" error={errors.last_name}>
                            <TextInput value={data.last_name} onChange={(event) => setData('last_name', event.target.value)} className="w-full" />
                        </Field>
                        <SelectField label="Status" name="status" data={data} setData={setData} errors={errors}>
                            {options.statuses.map((status) => <option key={status}>{status}</option>)}
                        </SelectField>
                    </div>
                </section>

                <section className="sw-panel p-5">
                    <h3 className="mb-4 text-base font-bold text-slate-900">Contact and System Access</h3>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field label="Email" error={errors.email}>
                            <TextInput type="email" value={data.email} onChange={(event) => setData('email', event.target.value)} className="w-full" />
                        </Field>
                        <Field label="Contact No." error={errors.contact_no}>
                            <TextInput value={data.contact_no} onChange={(event) => setData('contact_no', event.target.value)} className="w-full" />
                        </Field>
                        <div className="md:col-span-2">
                            <SelectField label="Linked Faculty User Account" name="user_id" data={data} setData={setData} errors={errors}>
                                <option value="">No linked login account</option>
                                {options.users.map((user) => <option key={user.id} value={user.id}>{user.label}</option>)}
                            </SelectField>
                            <p className="mt-2 text-xs text-slate-500">Optional. Link this profile to a Faculty user account for attendance and grade workflows.</p>
                        </div>
                    </div>
                </section>

                {edit && (
                    <section className="sw-panel overflow-x-auto">
                        <div className="border-b p-5">
                            <h3 className="text-base font-bold text-slate-900">Active Schedule Load</h3>
                            <p className="text-sm text-slate-500">Read-only view of current active schedules assigned to this faculty record.</p>
                        </div>
                        <table className="min-w-full">
                            <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="p-3">Subject</th>
                                    <th className="p-3">Section</th>
                                    <th className="p-3">Day / Time</th>
                                    <th className="p-3">Room</th>
                                    <th className="p-3">Term</th>
                                </tr>
                            </thead>
                            <tbody>
                                {schedule_load.map((schedule) => (
                                    <tr key={schedule.id} className="border-t">
                                        <td className="p-3 text-sm">{schedule.subject}</td>
                                        <td className="p-3 text-sm">{schedule.section}</td>
                                        <td className="p-3 text-sm">{schedule.day} · {schedule.time}</td>
                                        <td className="p-3 text-sm">{schedule.room}</td>
                                        <td className="p-3 text-sm">{schedule.term}</td>
                                    </tr>
                                ))}
                                {schedule_load.length === 0 && (
                                    <tr>
                                        <td colSpan="5" className="p-8 text-center text-slate-500">No active schedules assigned.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </section>
                )}

                <div className="flex justify-end gap-3">
                    <Link href={route('faculty.index')}>
                        <SecondaryButton type="button">Cancel</SecondaryButton>
                    </Link>
                    <PrimaryButton disabled={processing}>{processing ? 'Saving...' : 'Save Faculty'}</PrimaryButton>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
