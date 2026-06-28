import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import { useMemo } from 'react';

const modules = [
    ['manage_students', 'students', 'Student Management', 'Profiles, contacts, guardians, documents, and status.'],
    ['manage_admissions', 'admissions', 'Admissions', 'Applicants, requirements, review, and conversion.'],
    ['manage_enrollment', 'enrollment', 'Enrollment', 'Term registration, classes, and fee assessment.'],
    ['manage_academics', 'academic-setup', 'Academic Setup', 'School years, terms, programs, subjects, sections, rooms, and grading periods.'],
    ['manage_imports', 'imports', 'Data Import', 'CSV templates, validation preview, import confirmation, and history.'],
    ['manage_billing', 'billing', 'Billing & Payments', 'Assessments, payments, receipts, and collections.'],
    ['manage_attendance', 'attendance', 'Attendance', 'Daily attendance by assigned class.'],
    ['manage_grades', 'grades', 'Grades', 'Grade entry and submission by period.'],
    ['view_reports', 'reports', 'Reports', 'Academic, billing, enrollment, and operational reports.'],
];

const moduleHref = (slug) => {
    if (slug === 'students') return route('students.index');
    if (slug === 'admissions') return route('admissions.index');
    if (slug === 'academic-setup') return route('academic-setup.index');
    if (slug === 'imports') return route('imports.index');
    if (slug === 'enrollment') return route('enrollment.index');
    if (slug === 'billing') return route('billing.index');
    if (slug === 'attendance') return route('attendance.index');
    if (slug === 'grades') return route('grades.index');
    if (slug === 'reports') return route('reports.index');
    return route('modules.show', { module: slug });
};

function MetricCard({ metric }) {
    const content = (
        <div className="sw-panel h-full p-5 transition hover:border-blue-200 hover:shadow-storewise">
            <div className="text-xs font-bold uppercase tracking-wide text-slate-500">{metric.label}</div>
            <div className="mt-2 truncate text-2xl font-black text-slate-950">{metric.value}</div>
            <div className="mt-1 text-sm text-slate-500">{metric.hint}</div>
        </div>
    );

    return metric.href ? <Link href={metric.href}>{content}</Link> : content;
}

function ChartCard({ chart }) {
    const colors = ['bg-blue-700', 'bg-emerald-600', 'bg-amber-500', 'bg-violet-600', 'bg-rose-500', 'bg-sky-500'];
    const hasData = chart.items?.some((item) => Number(item.value) > 0);

    return (
        <div className="sw-panel p-5">
            <div className="text-base font-bold text-slate-900">{chart.title}</div>
            <div className="mt-1 text-sm text-slate-500">Visual summary</div>

            <div className="mt-5 space-y-4">
                {hasData ? chart.items.map((item, index) => (
                    <div key={`${chart.title}-${item.label}`}>
                        <div className="mb-1 flex items-center justify-between gap-3 text-sm">
                            <span className="truncate font-semibold text-slate-700">{item.label}</span>
                            <span className="shrink-0 font-black text-slate-900">{item.display}</span>
                        </div>
                        <div className="h-3 overflow-hidden rounded-full bg-slate-100">
                            <div className={`h-full rounded-full ${colors[index % colors.length]}`} style={{ width: `${item.percent}%` }} />
                        </div>
                    </div>
                )) : (
                    <div className="rounded-md bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        No chart data yet.
                    </div>
                )}
            </div>
        </div>
    );
}

export default function Dashboard({ today, role, metrics = [], attention = [], charts = [] }) {
    const { permissions = {}, app_settings: settings = {} } = usePage().props;
    const schoolName = settings.school_name || 'AstraCampus';
    const groupedMetrics = useMemo(() => metrics.reduce((groups, metric) => {
        const group = metric.group || 'Overview';
        groups[group] = groups[group] || [];
        groups[group].push(metric);
        return groups;
    }, {}), [metrics]);

    return (
        <AuthenticatedLayout header={<div><h2 className="text-xl font-semibold text-slate-800">Dashboard</h2><p className="mt-1 text-sm text-slate-500">{schoolName} operational workspace</p></div>}>
            <Head title="Dashboard" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    <section className="overflow-hidden rounded-lg bg-gradient-to-br from-[#0a2342] via-[#1d4f91] to-[#2563a8] p-6 text-white shadow-storewise sm:p-8">
                        <p className="text-sm font-semibold text-blue-100">{today}</p>
                        <h1 className="mt-2 text-3xl font-black tracking-tight">Welcome to {schoolName}</h1>
                        <p className="mt-2 max-w-2xl text-sm text-blue-100">You are signed in as <span className="font-bold text-white">{role}</span>. Choose a workspace to continue.</p>
                    </section>

                    {metrics.length > 0 && (
                        <section>
                            <div className="mb-3">
                                <h3 className="text-base font-bold text-slate-900">{role === 'Admin' ? 'All operations overview' : 'Operational metrics'}</h3>
                                <p className="text-sm text-slate-500">{role === 'Admin' ? 'Admin view includes student, academic, finance, and system activity.' : 'Quick snapshot based on your current role.'}</p>
                            </div>
                            <div className="space-y-5">
                                {Object.entries(groupedMetrics).map(([group, items]) => (
                                    <div key={group}>
                                        {Object.keys(groupedMetrics).length > 1 && <div className="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">{group}</div>}
                                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                            {items.map((metric) => <MetricCard key={metric.label} metric={metric} />)}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </section>
                    )}

                    {charts.length > 0 && (
                        <section>
                            <div className="mb-3">
                                <h3 className="text-base font-bold text-slate-900">Operational charts</h3>
                                <p className="text-sm text-slate-500">Graph view of current school activity.</p>
                            </div>
                            <div className="grid gap-4 lg:grid-cols-2">
                                {charts.map((chart) => <ChartCard key={chart.title} chart={chart} />)}
                            </div>
                        </section>
                    )}

                    {attention.length > 0 && (
                        <section className="sw-panel overflow-hidden">
                            <div className="border-b border-slate-100 px-5 py-4">
                                <h3 className="text-base font-bold text-slate-900">Attention needed</h3>
                                <p className="text-sm text-slate-500">Items worth checking before continuing.</p>
                            </div>
                            <div className="divide-y divide-slate-100">
                                {attention.map((item) => (
                                    <Link key={item.label} href={item.href} className="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-blue-50/60">
                                        <div>
                                            <div className="font-semibold text-slate-900">{item.label}</div>
                                            <div className="text-sm text-slate-500">Open related workspace</div>
                                        </div>
                                        <div className="rounded-full bg-blue-100 px-3 py-1 text-sm font-black text-blue-700">{item.value}</div>
                                    </Link>
                                ))}
                            </div>
                        </section>
                    )}

                    <section>
                        <div className="mb-3">
                            <h3 className="text-base font-bold text-slate-900">Your workspaces</h3>
                            <p className="text-sm text-slate-500">Modules available to your current role.</p>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {modules.filter(([permission]) => permissions[permission]).map(([permission, slug, title, description]) => (
                                <Link key={slug} href={moduleHref(slug)} className="sw-panel group p-5 transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-storewise">
                                    <div className="text-base font-bold text-slate-900 group-hover:text-blue-800">{title}</div>
                                    <p className="mt-2 text-sm leading-6 text-slate-500">{description}</p>
                                    <div className="mt-4 text-sm font-bold text-blue-700">Open workspace →</div>
                                </Link>
                            ))}
                            {permissions.view_student_portal && <Link href={route('portal.student')} className="sw-panel p-5"><div className="font-bold">Student Portal</div><p className="mt-2 text-sm text-slate-500">View your academic and billing information.</p></Link>}
                            {permissions.view_parent_portal && <Link href={route('portal.parent')} className="sw-panel p-5"><div className="font-bold">Parent / Guardian Portal</div><p className="mt-2 text-sm text-slate-500">View authorized student records.</p></Link>}
                        </div>
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
