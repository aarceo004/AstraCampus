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

export default function Form({ schedule, options, defaults = {} }) {
    const edit = !!schedule;
    const { data, setData, post, patch, processing, errors } = useForm({
        term_id: schedule?.term_id || defaults.term_id || '',
        section_id: schedule?.section_id || defaults.section_id || '',
        subject_id: schedule?.subject_id || '',
        faculty_id: schedule?.faculty_id || defaults.faculty_id || '',
        room_id: schedule?.room_id || defaults.room_id || '',
        day_of_week: schedule?.day_of_week || defaults.day_of_week || 'Monday',
        start_time: schedule?.start_time || defaults.start_time || '08:00',
        end_time: schedule?.end_time || defaults.end_time || '09:30',
        status: schedule?.status || 'Active',
        remarks: schedule?.remarks || '',
    });

    const submit = (event) => {
        event.preventDefault();
        if (edit) {
            patch(route('schedules.update', schedule.id));
            return;
        }
        post(route('schedules.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">{edit ? 'Edit Schedule' : 'New Schedule'}</h2>
                    <p className="text-sm text-slate-500">Assign term, section, subject, faculty, room, and meeting time.</p>
                </div>
            }
        >
            <Head title={edit ? 'Edit Schedule' : 'New Schedule'} />
            <form onSubmit={submit} className="mx-auto max-w-5xl space-y-5 px-4 py-8">
                <section className="sw-panel p-5">
                    <h3 className="mb-4 text-base font-bold text-slate-900">Class Schedule Details</h3>
                    <div className="grid gap-4 md:grid-cols-2">
                        <SelectField label="Term" name="term_id" data={data} setData={setData} errors={errors}>
                            <option value="">Select term</option>
                            {options.terms.map((term) => <option key={term.id} value={term.id}>{term.label}</option>)}
                        </SelectField>
                        <SelectField label="Section" name="section_id" data={data} setData={setData} errors={errors}>
                            <option value="">Select section</option>
                            {options.sections.map((section) => <option key={section.id} value={section.id}>{section.label}</option>)}
                        </SelectField>
                        <SelectField label="Subject" name="subject_id" data={data} setData={setData} errors={errors}>
                            <option value="">Select subject</option>
                            {options.subjects.map((subject) => <option key={subject.id} value={subject.id}>{subject.label}</option>)}
                        </SelectField>
                        <SelectField label="Faculty" name="faculty_id" data={data} setData={setData} errors={errors}>
                            <option value="">Select faculty</option>
                            {options.faculty.map((faculty) => <option key={faculty.id} value={faculty.id}>{faculty.label}</option>)}
                        </SelectField>
                        <SelectField label="Room" name="room_id" data={data} setData={setData} errors={errors}>
                            <option value="">Select room</option>
                            {options.rooms.map((room) => <option key={room.id} value={room.id}>{room.label}</option>)}
                        </SelectField>
                        <SelectField label="Day" name="day_of_week" data={data} setData={setData} errors={errors}>
                            {options.days.map((day) => <option key={day}>{day}</option>)}
                        </SelectField>
                        <Field label="Start Time" error={errors.start_time}>
                            <TextInput type="time" value={data.start_time} onChange={(event) => setData('start_time', event.target.value)} className="w-full" />
                        </Field>
                        <Field label="End Time" error={errors.end_time}>
                            <TextInput type="time" value={data.end_time} onChange={(event) => setData('end_time', event.target.value)} className="w-full" />
                        </Field>
                        <SelectField label="Status" name="status" data={data} setData={setData} errors={errors}>
                            {options.statuses.map((status) => <option key={status}>{status}</option>)}
                        </SelectField>
                        <div className="md:col-span-2">
                            <Field label="Remarks" error={errors.remarks}>
                                <textarea value={data.remarks} onChange={(event) => setData('remarks', event.target.value)} className="min-h-28 w-full rounded-md border-slate-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            </Field>
                        </div>
                    </div>
                </section>

                <div className="flex justify-end gap-3">
                    <Link href={route('schedules.index')}>
                        <SecondaryButton type="button">Cancel</SecondaryButton>
                    </Link>
                    <PrimaryButton disabled={processing}>{processing ? 'Saving...' : 'Save Schedule'}</PrimaryButton>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
