import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

const tabs = [
    ['departments', 'Departments', 'School divisions or colleges.'],
    ['programs', 'Programs', 'Courses or academic programs.'],
    ['school-years', 'School Years', 'Academic year calendar.'],
    ['terms', 'Terms', 'Semesters or grading terms.'],
    ['grading-periods', 'Grading Periods', 'Midterm, finals, or other grade submission periods.'],
    ['subjects', 'Subjects', 'Course or class subjects.'],
    ['sections', 'Sections', 'Student groupings per program/year.'],
    ['rooms', 'Rooms', 'Classrooms and laboratories.'],
];

const emptyForm = {
    department_code: '',
    department_name: '',
    department_id: '',
    program_code: '',
    program_name: '',
    level_type: 'College',
    school_year: '',
    school_year_id: '',
    term_code: '',
    term_name: '',
    term_id: '',
    period_code: '',
    period_name: '',
    weight_percent: '50.00',
    start_date: '',
    end_date: '',
    subject_code: '',
    subject_name: '',
    description: '',
    units: '3.00',
    subject_type: 'Lecture',
    program_id: '',
    section_code: '',
    section_name: '',
    year_level: '1',
    room_code: '',
    room_name: '',
    room_type: 'Lecture',
    capacity: '0',
    status: 'Active',
};

function formatDate(value) {
    if (!value) return '';
    return String(value).slice(0, 10);
}

function defaultsFor(resource) {
    const base = { ...emptyForm };
    if (resource === 'school-years' || resource === 'terms' || resource === 'grading-periods') {
        base.status = 'Open';
    }
    return base;
}

function optionLabel(option, codeKey, nameKey) {
    return [option[codeKey], option[nameKey]].filter(Boolean).join(' - ');
}

function Field({ label, error, children }) {
    return (
        <div>
            <InputLabel value={label} />
            <div className="mt-1">{children}</div>
            <InputError message={error} className="mt-1" />
        </div>
    );
}

function TextField({ label, name, data, setData, errors, type = 'text' }) {
    return (
        <Field label={label} error={errors[name]}>
            <TextInput type={type} value={data[name] ?? ''} onChange={(event) => setData(name, event.target.value)} className="w-full" />
        </Field>
    );
}

function SelectField({ label, name, data, setData, errors, children }) {
    return (
        <Field label={label} error={errors[name]}>
            <select value={data[name] ?? ''} onChange={(event) => setData(name, event.target.value)} className="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                {children}
            </select>
        </Field>
    );
}

function StatusField({ data, setData, errors, calendar = false }) {
    const statuses = calendar ? ['Open', 'Closed', 'Inactive'] : ['Active', 'Inactive'];

    return (
        <SelectField label="Status" name="status" data={data} setData={setData} errors={errors}>
            {statuses.map((status) => <option key={status}>{status}</option>)}
        </SelectField>
    );
}

function ResourceFields({ resource, data, setData, errors, options }) {
    if (resource === 'departments') {
        return (
            <>
                <TextField label="Department Code" name="department_code" data={data} setData={setData} errors={errors} />
                <TextField label="Department Name" name="department_name" data={data} setData={setData} errors={errors} />
                <StatusField data={data} setData={setData} errors={errors} />
            </>
        );
    }

    if (resource === 'programs') {
        return (
            <>
                <SelectField label="Department" name="department_id" data={data} setData={setData} errors={errors}>
                    <option value="">Select department</option>
                    {options.departments.map((department) => (
                        <option key={department.id} value={department.id}>{optionLabel(department, 'department_code', 'department_name')}</option>
                    ))}
                </SelectField>
                <TextField label="Program Code" name="program_code" data={data} setData={setData} errors={errors} />
                <TextField label="Program Name" name="program_name" data={data} setData={setData} errors={errors} />
                <SelectField label="Level Type" name="level_type" data={data} setData={setData} errors={errors}>
                    {['Pre-school', 'Elementary', 'Junior High', 'Senior High', 'College', 'Graduate'].map((level) => <option key={level}>{level}</option>)}
                </SelectField>
                <StatusField data={data} setData={setData} errors={errors} />
            </>
        );
    }

    if (resource === 'school-years') {
        return (
            <>
                <TextField label="School Year" name="school_year" data={data} setData={setData} errors={errors} />
                <TextField label="Start Date" name="start_date" data={data} setData={setData} errors={errors} type="date" />
                <TextField label="End Date" name="end_date" data={data} setData={setData} errors={errors} type="date" />
                <StatusField data={data} setData={setData} errors={errors} calendar />
            </>
        );
    }

    if (resource === 'terms') {
        return (
            <>
                <SelectField label="School Year" name="school_year_id" data={data} setData={setData} errors={errors}>
                    <option value="">Select school year</option>
                    {options.schoolYears.map((schoolYear) => <option key={schoolYear.id} value={schoolYear.id}>{schoolYear.school_year}</option>)}
                </SelectField>
                <TextField label="Term Code" name="term_code" data={data} setData={setData} errors={errors} />
                <TextField label="Term Name" name="term_name" data={data} setData={setData} errors={errors} />
                <TextField label="Start Date" name="start_date" data={data} setData={setData} errors={errors} type="date" />
                <TextField label="End Date" name="end_date" data={data} setData={setData} errors={errors} type="date" />
                <StatusField data={data} setData={setData} errors={errors} calendar />
            </>
        );
    }

    if (resource === 'grading-periods') {
        return (
            <>
                <SelectField label="Term" name="term_id" data={data} setData={setData} errors={errors}>
                    <option value="">Select term</option>
                    {options.terms.map((term) => <option key={term.id} value={term.id}>{term.label}</option>)}
                </SelectField>
                <TextField label="Period Code" name="period_code" data={data} setData={setData} errors={errors} />
                <TextField label="Period Name" name="period_name" data={data} setData={setData} errors={errors} />
                <TextField label="Weight %" name="weight_percent" data={data} setData={setData} errors={errors} type="number" />
                <StatusField data={data} setData={setData} errors={errors} calendar />
            </>
        );
    }

    if (resource === 'subjects') {
        return (
            <>
                <TextField label="Subject Code" name="subject_code" data={data} setData={setData} errors={errors} />
                <TextField label="Subject Name" name="subject_name" data={data} setData={setData} errors={errors} />
                <TextField label="Description" name="description" data={data} setData={setData} errors={errors} />
                <TextField label="Units" name="units" data={data} setData={setData} errors={errors} type="number" />
                <SelectField label="Subject Type" name="subject_type" data={data} setData={setData} errors={errors}>
                    {['Lecture', 'Laboratory', 'Lecture/Lab', 'Practicum'].map((type) => <option key={type}>{type}</option>)}
                </SelectField>
                <StatusField data={data} setData={setData} errors={errors} />
            </>
        );
    }

    if (resource === 'sections') {
        return (
            <>
                <SelectField label="Program" name="program_id" data={data} setData={setData} errors={errors}>
                    <option value="">Select program</option>
                    {options.programs.map((program) => <option key={program.id} value={program.id}>{optionLabel(program, 'program_code', 'program_name')}</option>)}
                </SelectField>
                <TextField label="Section Code" name="section_code" data={data} setData={setData} errors={errors} />
                <TextField label="Section Name" name="section_name" data={data} setData={setData} errors={errors} />
                <TextField label="Year Level" name="year_level" data={data} setData={setData} errors={errors} type="number" />
                <TextField label="Capacity" name="capacity" data={data} setData={setData} errors={errors} type="number" />
                <StatusField data={data} setData={setData} errors={errors} />
            </>
        );
    }

    return (
        <>
            <TextField label="Room Code" name="room_code" data={data} setData={setData} errors={errors} />
            <TextField label="Room Name" name="room_name" data={data} setData={setData} errors={errors} />
            <TextField label="Room Type" name="room_type" data={data} setData={setData} errors={errors} />
            <TextField label="Capacity" name="capacity" data={data} setData={setData} errors={errors} type="number" />
            <StatusField data={data} setData={setData} errors={errors} />
        </>
    );
}

function displayRows(resource, records) {
    const value = (row, key) => row[key] ?? '-';

    return {
        departments: {
            headers: ['Code', 'Department', 'Status'],
            rows: records.map((row) => [value(row, 'department_code'), value(row, 'department_name'), value(row, 'status')]),
        },
        programs: {
            headers: ['Code', 'Program', 'Department', 'Level', 'Status'],
            rows: records.map((row) => [value(row, 'program_code'), value(row, 'program_name'), row.department?.department_name || '-', value(row, 'level_type'), value(row, 'status')]),
        },
        'school-years': {
            headers: ['School Year', 'Start', 'End', 'Status'],
            rows: records.map((row) => [value(row, 'school_year'), formatDate(row.start_date), formatDate(row.end_date), value(row, 'status')]),
        },
        terms: {
            headers: ['Code', 'Term', 'School Year', 'Start', 'End', 'Status'],
            rows: records.map((row) => [value(row, 'term_code'), value(row, 'term_name'), row.school_year?.school_year || row.schoolYear?.school_year || '-', formatDate(row.start_date), formatDate(row.end_date), value(row, 'status')]),
        },
        'grading-periods': {
            headers: ['Code', 'Period', 'Term', 'Weight', 'Status'],
            rows: records.map((row) => [value(row, 'period_code'), value(row, 'period_name'), row.term?.term_name || '-', `${value(row, 'weight_percent')}%`, value(row, 'status')]),
        },
        subjects: {
            headers: ['Code', 'Subject', 'Units', 'Type', 'Status'],
            rows: records.map((row) => [value(row, 'subject_code'), value(row, 'subject_name'), value(row, 'units'), value(row, 'subject_type'), value(row, 'status')]),
        },
        sections: {
            headers: ['Code', 'Section', 'Program', 'Year', 'Capacity', 'Status'],
            rows: records.map((row) => [value(row, 'section_code'), value(row, 'section_name'), row.program?.program_name || '-', value(row, 'year_level'), value(row, 'capacity'), value(row, 'status')]),
        },
        rooms: {
            headers: ['Code', 'Room', 'Type', 'Capacity', 'Status'],
            rows: records.map((row) => [value(row, 'room_code'), value(row, 'room_name'), value(row, 'room_type'), value(row, 'capacity'), value(row, 'status')]),
        },
    }[resource];
}

function dataFromRecord(resource, record) {
    const data = { ...defaultsFor(resource) };

    for (const key of Object.keys(data)) {
        if (record[key] !== undefined && record[key] !== null) {
            data[key] = key.includes('date') ? formatDate(record[key]) : String(record[key]);
        }
    }

    return data;
}

export default function Index({ activeTab, records, options, filters = {} }) {
    const [resource, setResource] = useState(activeTab);
    const [editing, setEditing] = useState(null);
    const [search, setSearch] = useState(filters.search || '');
    const { data, setData, post, patch, processing, errors, clearErrors } = useForm(defaultsFor(activeTab));
    const activeMeta = useMemo(() => tabs.find(([key]) => key === resource), [resource]);
    const currentPaginator = records[resource] || { data: [] };
    const currentRecords = currentPaginator.data || [];
    const table = displayRows(resource, currentRecords);

    useEffect(() => {
        setResource(activeTab);
        setSearch(filters.search || '');
        setEditing(null);
        setData(defaultsFor(activeTab));
        clearErrors();
    }, [activeTab]);

    const switchTab = (tab) => {
        router.get(route('academic-setup.index'), { tab }, { preserveScroll: true });
    };

    const searchRecords = (event) => {
        event.preventDefault();
        router.get(route('academic-setup.index'), { tab: resource, search }, { preserveScroll: true, preserveState: true });
    };

    const resetSearch = () => {
        setSearch('');
        router.get(route('academic-setup.index'), { tab: resource }, { preserveScroll: true });
    };

    const submit = (event) => {
        event.preventDefault();
        const target = editing
            ? route('academic-setup.update', { resource, id: editing.id })
            : route('academic-setup.store', { resource });
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                setEditing(null);
                setData(defaultsFor(resource));
            },
        };

        if (editing) {
            patch(target, options);
            return;
        }

        post(target, options);
    };

    const edit = (record) => {
        setEditing(record);
        setData(dataFromRecord(resource, record));
        clearErrors();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const remove = (record) => {
        if (confirm('Delete this academic setup record? If already used, the system will block deletion.')) {
            router.delete(route('academic-setup.destroy', { resource, id: record.id }), { preserveScroll: true });
        }
    };

    const cancel = () => {
        setEditing(null);
        setData(defaultsFor(resource));
        clearErrors();
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold">Academic Setup</h2>
                    <p className="text-sm text-slate-500">Master files for programs, terms, subjects, sections, and rooms.</p>
                </div>
            }
        >
            <Head title="Academic Setup" />
            <div className="mx-auto max-w-7xl space-y-5 px-4 py-8">
                <div className="sw-panel overflow-x-auto p-2">
                    <div className="flex min-w-max gap-2">
                        {tabs.map(([key, label]) => (
                            <button
                                key={key}
                                type="button"
                                onClick={() => switchTab(key)}
                                className={`rounded-md px-3 py-2 text-sm font-bold transition ${resource === key ? 'bg-blue-700 text-white' : 'text-slate-600 hover:bg-slate-100'}`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </div>

                <form onSubmit={submit} className="sw-panel p-5">
                    <div className="mb-5 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h3 className="text-base font-bold text-slate-900">{editing ? `Edit ${activeMeta[1]}` : `New ${activeMeta[1]}`}</h3>
                            <p className="text-sm text-slate-500">{activeMeta[2]}</p>
                        </div>
                        {editing && <SecondaryButton type="button" onClick={cancel}>Cancel Edit</SecondaryButton>}
                    </div>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <ResourceFields resource={resource} data={data} setData={setData} errors={errors} options={options} />
                    </div>
                    <div className="mt-5 flex justify-end">
                        <PrimaryButton disabled={processing}>{processing ? 'Saving...' : editing ? 'Update Record' : 'Save Record'}</PrimaryButton>
                    </div>
                </form>

                <form onSubmit={searchRecords} className="sw-panel flex flex-col gap-3 p-4 md:flex-row">
                    <TextInput
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        className="w-full"
                        placeholder={`Search ${activeMeta[1].toLowerCase()} by code, name, or status`}
                    />
                    <div className="flex gap-2">
                        <PrimaryButton type="submit">Search</PrimaryButton>
                        <SecondaryButton type="button" onClick={resetSearch}>Reset</SecondaryButton>
                    </div>
                </form>

                <div className="sw-panel overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="min-w-full">
                            <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    {table.headers.map((header) => <th key={header} className="p-3">{header}</th>)}
                                    <th className="p-3"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {currentRecords.map((record, rowIndex) => (
                                    <tr key={record.id} className="border-t">
                                        {table.rows[rowIndex].map((cell, cellIndex) => (
                                            <td key={cellIndex} className="p-3 text-sm">{cell}</td>
                                        ))}
                                        <td className="p-3 text-right">
                                            <div className="flex justify-end gap-2">
                                                <SecondaryButton type="button" onClick={() => edit(record)}>Edit</SecondaryButton>
                                                <DangerButton type="button" onClick={() => remove(record)}>Delete</DangerButton>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {currentRecords.length === 0 && (
                                    <tr>
                                        <td colSpan={table.headers.length + 1} className="p-8 text-center text-slate-500">No records found for this tab.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <PaginationFooter paginator={currentPaginator} label={activeMeta[1].toLowerCase()} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
