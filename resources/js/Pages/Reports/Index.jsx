import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';

const typeNeeds = {
    overview: [],
    students: ['search', 'status'],
    enrollment: ['search', 'status', 'term_id', 'section_id', 'date_from', 'date_to'],
    billing: ['search', 'status', 'date_from', 'date_to'],
    attendance: ['term_id', 'section_id', 'subject_id', 'date_from', 'date_to'],
    grades: ['status', 'term_id', 'section_id', 'subject_id'],
};

function Field({ label, children }) {
    return (
        <label className="block text-sm font-medium text-slate-700">
            {label}
            <div className="mt-1">{children}</div>
        </label>
    );
}

export default function Index({ reportTypes, report, filters, options }) {
    const { app_settings: settings = {}, auth = {} } = usePage().props;
    const { data, setData, get, processing } = useForm(filters);
    const visibleFields = typeNeeds[data.type] || [];
    const rows = report.rows || [];
    const schoolName = settings.school_name || 'AstraCampus';
    const generatedAt = new Date().toLocaleString();

    const goToType = (type) => {
        router.get(route('reports.index', { type }), {}, { preserveScroll: true });
    };

    const submit = (event) => {
        event.preventDefault();
        get(route('reports.index', { type: data.type }), {
            preserveScroll: true,
            preserveState: true,
        });
    };

    const reset = () => router.get(route('reports.index', { type: data.type }), {}, { preserveScroll: true });

    const currentStatuses = options.statuses[data.type] || [];
    const selectClass = 'w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500';

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-semibold">Reports</h2>
                        <p className="text-sm text-slate-500">Review generated reports, then print only when ready.</p>
                    </div>
                </div>
            }
        >
            <Head title="Reports" />
            <div className="mx-auto max-w-7xl space-y-5 px-4 py-8 print:max-w-none print:space-y-3 print:px-0 print:py-0">
                <div className="sw-panel overflow-x-auto p-2 print:hidden">
                    <div className="flex min-w-max gap-2">
                        {reportTypes.map((type) => (
                            <button
                                key={type.key}
                                type="button"
                                onClick={() => goToType(type.key)}
                                className={`rounded-md px-3 py-2 text-sm font-bold transition ${report.type === type.key ? 'bg-blue-700 text-white' : 'text-slate-600 hover:bg-slate-100'}`}
                            >
                                {type.label}
                            </button>
                        ))}
                    </div>
                </div>

                <form onSubmit={submit} className="sw-panel grid gap-3 p-4 md:grid-cols-2 xl:grid-cols-4 print:hidden">
                    <Field label="Report Type">
                        <select value={data.type} onChange={(event) => setData('type', event.target.value)} className={selectClass}>
                            {reportTypes.map((type) => <option key={type.key} value={type.key}>{type.label}</option>)}
                        </select>
                    </Field>

                    {visibleFields.includes('search') && (
                        <Field label="Search">
                            <TextInput value={data.search || ''} onChange={(event) => setData('search', event.target.value)} className="w-full" placeholder="No., name, or keyword" />
                        </Field>
                    )}

                    {visibleFields.includes('status') && (
                        <Field label="Status">
                            <select value={data.status || ''} onChange={(event) => setData('status', event.target.value)} className={selectClass}>
                                <option value="">All statuses</option>
                                {currentStatuses.map((status) => <option key={status}>{status}</option>)}
                            </select>
                        </Field>
                    )}

                    {visibleFields.includes('term_id') && (
                        <Field label="Term">
                            <select value={data.term_id || ''} onChange={(event) => setData('term_id', event.target.value)} className={selectClass}>
                                <option value="">All terms</option>
                                {options.terms.map((term) => <option key={term.id} value={term.id}>{term.label}</option>)}
                            </select>
                        </Field>
                    )}

                    {visibleFields.includes('section_id') && (
                        <Field label="Section">
                            <select value={data.section_id || ''} onChange={(event) => setData('section_id', event.target.value)} className={selectClass}>
                                <option value="">All sections</option>
                                {options.sections.map((section) => <option key={section.id} value={section.id}>{section.label}</option>)}
                            </select>
                        </Field>
                    )}

                    {visibleFields.includes('subject_id') && (
                        <Field label="Subject">
                            <select value={data.subject_id || ''} onChange={(event) => setData('subject_id', event.target.value)} className={selectClass}>
                                <option value="">All subjects</option>
                                {options.subjects.map((subject) => <option key={subject.id} value={subject.id}>{subject.label}</option>)}
                            </select>
                        </Field>
                    )}

                    {visibleFields.includes('date_from') && (
                        <Field label="Date From">
                            <TextInput type="date" value={data.date_from || ''} onChange={(event) => setData('date_from', event.target.value)} className="w-full" />
                        </Field>
                    )}

                    {visibleFields.includes('date_to') && (
                        <Field label="Date To">
                            <TextInput type="date" value={data.date_to || ''} onChange={(event) => setData('date_to', event.target.value)} className="w-full" />
                        </Field>
                    )}

                    <div className="flex items-end gap-2">
                        <PrimaryButton disabled={processing}>Apply Filters</PrimaryButton>
                        <SecondaryButton type="button" onClick={reset}>Reset</SecondaryButton>
                    </div>
                </form>

                <section className="hidden print:block">
                    <div className="border-b border-slate-300 pb-3 text-center">
                        <div className="text-lg font-black uppercase tracking-wide text-slate-950">{schoolName}</div>
                        <div className="text-xs text-slate-600">Integrated Student Information System</div>
                        <div className="mt-3 text-base font-black uppercase text-slate-950">{report.title}</div>
                        <div className="mt-1 text-[11px] text-slate-500">Generated: {generatedAt} · Prepared by: {auth.user?.name ?? '-'}</div>
                    </div>
                </section>

                <section className="sw-panel p-5 print:border-0 print:p-0 print:shadow-none">
                    <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div className="text-sm font-bold uppercase tracking-wide text-blue-700 print:hidden">AstraCampus Report Preview</div>
                            <h1 className="text-2xl font-black text-slate-900 print:hidden">{report.title}</h1>
                            <p className="text-sm text-slate-500 print:hidden">Showing up to {report.preview_limit || 15} rows for fast review. Use Print Report after checking the result.</p>
                        </div>
                        <div className="print:hidden">
                            <SecondaryButton type="button" onClick={() => window.print()}>Print Report</SecondaryButton>
                        </div>
                    </div>

                    <div className="grid gap-3 md:grid-cols-3 xl:grid-cols-6 print:grid-cols-3 print:gap-1">
                        {Object.entries(report.summary || {}).map(([label, value]) => (
                            <div key={label} className="rounded-md border border-slate-200 bg-slate-50 p-4 print:rounded-none print:p-2">
                                <div className="text-xs font-bold uppercase tracking-wide text-slate-500 print:text-[9px]">{label}</div>
                                <div className="mt-1 text-xl font-black text-slate-900 print:text-sm">{value}</div>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="sw-panel overflow-x-auto print:border-0 print:shadow-none">
                    <table className="min-w-full print:text-[10px]">
                        <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                            <tr>
                                {report.columns.map((column) => (
                                    <th key={column.key} className={`p-3 print:border-b print:border-slate-400 print:p-1.5 text-${column.align || 'left'}`}>{column.label}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row, index) => (
                                <tr key={index} className="border-t">
                                    {report.columns.map((column) => (
                                        <td key={column.key} className={`p-3 print:p-1.5 text-${column.align || 'left'} text-sm print:text-[10px]`}>{row[column.key] ?? '-'}</td>
                                    ))}
                                </tr>
                            ))}
                            {rows.length === 0 && (
                                <tr>
                                    <td colSpan={report.columns.length} className="p-8 text-center text-slate-500">No report rows found.</td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </section>
            </div>
        </AuthenticatedLayout>
    );
}
