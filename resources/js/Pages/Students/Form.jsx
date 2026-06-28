import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const Field = ({ label, error, children }) => (
    <label className="block text-sm font-medium text-slate-700">
        {label}
        <div className="mt-1">{children}</div>
        <InputError message={error} className="mt-1" />
    </label>
);

const Section = ({ title, children }) => (
    <section className="sw-panel p-5">
        <h3 className="mb-4 font-bold text-slate-900">{title}</h3>
        <div className="grid gap-4 md:grid-cols-2">{children}</div>
    </section>
);

export default function Form({ student }) {
    const edit = !!student;
    const { data, setData, post, transform, processing, errors } = useForm({
        student_no: student?.student_no || '',
        first_name: student?.first_name || '',
        middle_name: student?.middle_name || '',
        last_name: student?.last_name || '',
        suffix: student?.suffix || '',
        birth_date: student?.birth_date || '',
        sex: student?.sex || 'Male',
        student_type: student?.student_type || 'New',
        status: student?.status || 'Active',
        photo: null,
        mobile_no: student?.contact?.mobile_no || '',
        email: student?.contact?.email || '',
        address_line: student?.address?.address_line || '',
        city: student?.address?.city || '',
        guardian_name: student?.guardian?.full_name || '',
        guardian_type: student?.guardian?.guardian_type || 'Guardian',
        guardian_contact_no: student?.guardian?.contact_no || '',
    });

    const submit = (event) => {
        event.preventDefault();
        transform((form) => edit ? { ...form, _method: 'put' } : form);
        post(edit ? route('students.update', student.id) : route('students.store'), { forceFormData: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">{edit ? 'Edit Student' : 'New Student'}</h2>
                    <p className="text-sm text-slate-500">Maintain official student master records after admission conversion or direct encoding.</p>
                </div>
            }
        >
            <Head title="Student" />
            <form onSubmit={submit} className="mx-auto max-w-5xl space-y-5 px-4 py-8">
                <Section title="Student Photo">
                    <div className="flex items-center gap-5 md:col-span-2">
                        {data.photo ? (
                            <img src={URL.createObjectURL(data.photo)} className="h-24 w-24 rounded-lg object-cover" alt="" />
                        ) : student?.photo_url ? (
                            <img src={student.photo_url} className="h-24 w-24 rounded-lg object-cover" alt="" />
                        ) : (
                            <div className="flex h-24 w-24 items-center justify-center rounded-lg bg-slate-100 text-slate-400">No photo</div>
                        )}
                        <Field label="Upload photo" error={errors.photo}>
                            <input type="file" accept="image/*" onChange={(event) => setData('photo', event.target.files[0])} />
                        </Field>
                    </div>
                </Section>

                <Section title="Personal Information">
                    {[
                        ['student_no', 'Student No.'],
                        ['last_name', 'Last Name'],
                        ['first_name', 'First Name'],
                        ['middle_name', 'Middle Name'],
                        ['birth_date', 'Birth Date'],
                    ].map(([key, label]) => (
                        <Field key={key} label={label} error={errors[key]}>
                            <TextInput type={key === 'birth_date' ? 'date' : 'text'} value={data[key]} onChange={(event) => setData(key, event.target.value)} className="w-full" />
                        </Field>
                    ))}
                    <Field label="Sex" error={errors.sex}>
                        <select value={data.sex} onChange={(event) => setData('sex', event.target.value)} className="w-full rounded-md border-slate-300">
                            <option>Male</option>
                            <option>Female</option>
                        </select>
                    </Field>
                    <Field label="Student Type">
                        <select value={data.student_type} onChange={(event) => setData('student_type', event.target.value)} className="w-full rounded-md border-slate-300">
                            {['New', 'Transferee', 'Continuing', 'Returnee'].map((value) => <option key={value}>{value}</option>)}
                        </select>
                    </Field>
                    <Field label="Status">
                        <select value={data.status} onChange={(event) => setData('status', event.target.value)} className="w-full rounded-md border-slate-300">
                            {['Active', 'Inactive', 'Dropped', 'Transferred', 'Graduated'].map((value) => <option key={value}>{value}</option>)}
                        </select>
                    </Field>
                </Section>

                <Section title="Student Contact">
                    {[
                        ['mobile_no', 'Student Mobile No.'],
                        ['email', 'Student Email'],
                        ['address_line', 'Home Address'],
                        ['city', 'City'],
                    ].map(([key, label]) => (
                        <Field key={key} label={label} error={errors[key]}>
                            <TextInput value={data[key]} onChange={(event) => setData(key, event.target.value)} className="w-full" />
                        </Field>
                    ))}
                </Section>

                <Section title="Guardian Information">
                    {[
                        ['guardian_name', 'Guardian Name'],
                        ['guardian_contact_no', 'Guardian Contact No.'],
                    ].map(([key, label]) => (
                        <Field key={key} label={label} error={errors[key]}>
                            <TextInput value={data[key]} onChange={(event) => setData(key, event.target.value)} className="w-full" />
                        </Field>
                    ))}
                </Section>

                <div className="flex justify-end gap-3">
                    <Link href={route('students.index')}>
                        <SecondaryButton>Cancel</SecondaryButton>
                    </Link>
                    <PrimaryButton disabled={processing}>{processing ? 'Saving...' : 'Save Student'}</PrimaryButton>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
