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

function Section({ title, children }) {
    return (
        <section className="sw-panel p-5">
            <h3 className="mb-4 text-base font-bold text-slate-900">{title}</h3>
            <div className="grid gap-4 md:grid-cols-2">{children}</div>
        </section>
    );
}

export default function Form({ applicant, programs, nextApplicationNo }) {
    const edit = !!applicant;
    const locked = !!applicant?.converted_student_id;
    const { data, setData, post, transform, processing, errors } = useForm({
        application_no: applicant?.application_no || nextApplicationNo || '',
        first_name: applicant?.first_name || '',
        middle_name: applicant?.middle_name || '',
        last_name: applicant?.last_name || '',
        birth_date: applicant?.birth_date || '',
        sex: applicant?.sex || 'Male',
        program_id: applicant?.program_id || '',
        previous_school: applicant?.previous_school || '',
        contact_no: applicant?.contact_no || '',
        email: applicant?.email || '',
        address_line: applicant?.address_line || '',
        guardian_name: applicant?.guardian_name || '',
        guardian_contact_no: applicant?.guardian_contact_no || '',
        application_date: applicant?.application_date || new Date().toISOString().slice(0, 10),
        status: applicant?.status || 'Pending',
        remarks: applicant?.remarks || '',
        photo: null,
        documents: [],
    });

    const submit = (event) => {
        event.preventDefault();
        transform((form) => edit ? { ...form, _method: 'put' } : form);
        post(edit ? route('admissions.update', applicant.id) : route('admissions.store'), { forceFormData: true });
    };

    const photoPreview = data.photo ? URL.createObjectURL(data.photo) : applicant?.photo_url;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">{edit ? 'Edit Applicant' : 'New Applicant'}</h2>
                    <p className="text-sm text-slate-500">Capture applicant information before admission approval and student conversion.</p>
                </div>
            }
        >
            <Head title={edit ? 'Edit Applicant' : 'New Applicant'} />
            <form onSubmit={submit} className="mx-auto max-w-5xl space-y-5 px-4 py-8">
                {locked && (
                    <div className="rounded-md border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                        This applicant has already been converted to student no. {applicant.converted_student_no}.
                    </div>
                )}

                <Section title="Applicant Photo">
                    <div className="flex items-center gap-5 md:col-span-2">
                        {photoPreview ? (
                            <img src={photoPreview} className="h-24 w-24 rounded-lg object-cover" alt="" />
                        ) : (
                            <div className="flex h-24 w-24 items-center justify-center rounded-lg bg-slate-100 text-sm text-slate-400">No photo</div>
                        )}
                        <Field label="Upload photo" error={errors.photo}>
                            <input disabled={locked} type="file" accept="image/*" onChange={(event) => setData('photo', event.target.files[0])} />
                        </Field>
                    </div>
                </Section>

                <Section title="Application Details">
                    <Field label="Application No." error={errors.application_no}>
                        <TextInput disabled={locked} value={data.application_no} onChange={(event) => setData('application_no', event.target.value)} className="w-full" />
                    </Field>
                    <Field label="Application Date" error={errors.application_date}>
                        <TextInput disabled={locked} type="date" value={data.application_date} onChange={(event) => setData('application_date', event.target.value)} className="w-full" />
                    </Field>
                    <Field label="Status" error={errors.status}>
                        <select disabled={locked} value={data.status} onChange={(event) => setData('status', event.target.value)} className="w-full rounded-md border-slate-300">
                            {['Pending', 'For Review', 'Accepted', 'Rejected'].map((status) => <option key={status}>{status}</option>)}
                        </select>
                    </Field>
                    <Field label="Preferred Program" error={errors.program_id}>
                        <select disabled={locked} value={data.program_id} onChange={(event) => setData('program_id', event.target.value)} className="w-full rounded-md border-slate-300">
                            <option value="">Select program</option>
                            {programs.map((program) => <option key={program.id} value={program.id}>{program.label}</option>)}
                        </select>
                    </Field>
                    <Field label="Previous School" error={errors.previous_school}>
                        <TextInput disabled={locked} value={data.previous_school} onChange={(event) => setData('previous_school', event.target.value)} className="w-full" />
                    </Field>
                </Section>

                <Section title="Personal Information">
                    {[
                        ['last_name', 'Last Name'],
                        ['first_name', 'First Name'],
                        ['middle_name', 'Middle Name'],
                    ].map(([key, label]) => (
                        <Field key={key} label={label} error={errors[key]}>
                            <TextInput disabled={locked} value={data[key]} onChange={(event) => setData(key, event.target.value)} className="w-full" />
                        </Field>
                    ))}
                    <Field label="Birth Date" error={errors.birth_date}>
                        <TextInput disabled={locked} type="date" value={data.birth_date} onChange={(event) => setData('birth_date', event.target.value)} className="w-full" />
                    </Field>
                    <Field label="Sex" error={errors.sex}>
                        <select disabled={locked} value={data.sex} onChange={(event) => setData('sex', event.target.value)} className="w-full rounded-md border-slate-300">
                            <option>Male</option>
                            <option>Female</option>
                        </select>
                    </Field>
                </Section>

                <Section title="Applicant Contact">
                    {[
                        ['contact_no', 'Applicant Contact No.'],
                        ['email', 'Applicant Email'],
                        ['address_line', 'Home Address'],
                    ].map(([key, label]) => (
                        <Field key={key} label={label} error={errors[key]}>
                            <TextInput disabled={locked} value={data[key]} onChange={(event) => setData(key, event.target.value)} className="w-full" />
                        </Field>
                    ))}
                </Section>

                <Section title="Guardian Information">
                    {[
                        ['guardian_name', 'Guardian Name'],
                        ['guardian_contact_no', 'Guardian Contact No.'],
                    ].map(([key, label]) => (
                        <Field key={key} label={label} error={errors[key]}>
                            <TextInput disabled={locked} value={data[key]} onChange={(event) => setData(key, event.target.value)} className="w-full" />
                        </Field>
                    ))}
                </Section>

                <Section title="Requirements">
                    <div className="md:col-span-2">
                        <Field label="Upload requirement files" error={errors.documents}>
                            <input
                                disabled={locked}
                                type="file"
                                multiple
                                onChange={(event) => setData('documents', Array.from(event.target.files))}
                            />
                        </Field>
                        {applicant?.documents?.length > 0 && (
                            <div className="mt-4 rounded-md border border-slate-200">
                                {applicant.documents.map((document) => (
                                    <a key={document.id} href={document.url} target="_blank" className="flex items-center justify-between border-b border-slate-200 px-3 py-2 text-sm last:border-b-0">
                                        <span>{document.original_name}</span>
                                        <span className="text-xs font-bold text-blue-700">{document.status}</span>
                                    </a>
                                ))}
                            </div>
                        )}
                    </div>
                    <div className="md:col-span-2">
                        <Field label="Remarks" error={errors.remarks}>
                            <textarea
                                disabled={locked}
                                value={data.remarks}
                                onChange={(event) => setData('remarks', event.target.value)}
                                className="min-h-28 w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            />
                        </Field>
                    </div>
                </Section>

                <div className="flex justify-end gap-3">
                    <Link href={route('admissions.index')}>
                        <SecondaryButton type="button">Cancel</SecondaryButton>
                    </Link>
                    {!locked && <PrimaryButton disabled={processing}>{processing ? 'Saving...' : 'Save Applicant'}</PrimaryButton>}
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
