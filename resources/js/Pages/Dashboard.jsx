import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';

const modules = [
    ['manage_students', 'students', 'Student Management', 'Profiles, contacts, guardians, documents, and status.'],
    ['manage_admissions', 'admissions', 'Admissions', 'Applicants, requirements, review, and conversion.'],
    ['manage_enrollment', 'enrollment', 'Enrollment', 'Term registration, classes, and fee assessment.'],
    ['manage_billing', 'billing', 'Billing & Payments', 'Assessments, payments, receipts, and collections.'],
    ['manage_attendance', 'attendance', 'Attendance', 'Daily attendance by assigned class.'],
    ['manage_grades', 'grades', 'Grades', 'Grade entry and submission by period.'],
    ['view_reports', 'reports', 'Reports', 'Academic, billing, enrollment, and operational reports.'],
];

export default function Dashboard({ today, role }) {
    const { permissions = {}, app_settings: settings = {} } = usePage().props;
    const schoolName = settings.school_name || 'AstraCampus';

    return (
        <AuthenticatedLayout header={<div><h2 className="text-xl font-semibold text-slate-800">Dashboard</h2><p className="mt-1 text-sm text-slate-500">{schoolName} operational workspace</p></div>}>
            <Head title="Dashboard" />
            <div className="py-8"><div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section className="overflow-hidden rounded-lg bg-gradient-to-br from-[#0a2342] via-[#1d4f91] to-[#2563a8] p-6 text-white shadow-storewise sm:p-8">
                    <p className="text-sm font-semibold text-blue-100">{today}</p>
                    <h1 className="mt-2 text-3xl font-black tracking-tight">Welcome to {schoolName}</h1>
                    <p className="mt-2 max-w-2xl text-sm text-blue-100">You are signed in as <span className="font-bold text-white">{role}</span>. Choose a workspace to continue.</p>
                </section>
                <section><div className="mb-3"><h3 className="text-base font-bold text-slate-900">Your workspaces</h3><p className="text-sm text-slate-500">Modules available to your current role.</p></div>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {modules.filter(([permission]) => permissions[permission]).map(([permission, slug, title, description]) => (
                            <Link key={slug} href={slug === 'students' ? route('students.index') : route('modules.show', { module: slug })} className="sw-panel group p-5 transition hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-storewise">
                                <div className="text-base font-bold text-slate-900 group-hover:text-blue-800">{title}</div><p className="mt-2 text-sm leading-6 text-slate-500">{description}</p><div className="mt-4 text-sm font-bold text-blue-700">Open workspace →</div>
                            </Link>
                        ))}
                        {permissions.view_student_portal && <Link href={route('portal.student')} className="sw-panel p-5"><div className="font-bold">Student Portal</div><p className="mt-2 text-sm text-slate-500">View your academic and billing information.</p></Link>}
                        {permissions.view_parent_portal && <Link href={route('portal.parent')} className="sw-panel p-5"><div className="font-bold">Parent / Guardian Portal</div><p className="mt-2 text-sm text-slate-500">View authorized student records.</p></Link>}
                    </div>
                </section>
            </div></div>
        </AuthenticatedLayout>
    );
}
