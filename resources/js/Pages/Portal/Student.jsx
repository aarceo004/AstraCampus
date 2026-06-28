import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Student({ account, student, cards }) {
    return (
        <AuthenticatedLayout header={<div><h2 className="text-xl font-semibold text-slate-800">Student Portal</h2><p className="mt-1 text-sm text-slate-500">Personal academic workspace for enrolled students.</p></div>}>
            <Head title="Student Portal" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    <section className="overflow-hidden rounded-lg bg-gradient-to-br from-[#0a2342] via-[#1d4f91] to-[#2563a8] p-6 text-white shadow-storewise">
                        <div className="text-sm font-semibold text-blue-100">Signed in as {account.role}</div>
                        <h1 className="mt-2 text-3xl font-black tracking-tight">{account.name}</h1>
                        <p className="mt-2 max-w-2xl text-sm text-blue-100">
                            {student ? `${student.student_no} - ${student.status} - ${student.student_type}` : 'This account is not yet linked to a student record.'}
                        </p>
                    </section>

                    {!student ? (
                        <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {cards.map((card) => (
                                <div key={card.title} className="sw-panel p-5">
                                    <div className="text-base font-bold text-slate-900">{card.title}</div>
                                    <p className="mt-2 text-sm leading-6 text-slate-500">{card.description}</p>
                                    <div className="mt-4 rounded-md bg-blue-50 px-3 py-2 text-xs font-bold uppercase tracking-wide text-blue-700">Ready for data linking</div>
                                </div>
                            ))}
                        </section>
                    ) : (
                        <>
                            <section className="grid gap-4 md:grid-cols-4">
                                <Summary title="Current Term" value={student.enrollment?.term ?? '-'} />
                                <Summary title="Section" value={student.enrollment?.section ?? '-'} />
                                <Summary title="Balance" value={student.billing?.balance ?? 'PHP 0.00'} />
                                <Summary title="Guardian" value={student.guardian ?? '-'} />
                            </section>

                            <section className="grid gap-4 lg:grid-cols-2">
                                <Panel title="Profile">
                                    <Info label="Student No." value={student.student_no} />
                                    <Info label="Name" value={student.name} />
                                    <Info label="Birth Date" value={student.birth_date} />
                                    <Info label="Sex" value={student.sex} />
                                    <Info label="Contact" value={student.contact ?? '-'} />
                                </Panel>
                                <Panel title="Billing">
                                    <Info label="Billing No." value={student.billing?.billing_no ?? '-'} />
                                    <Info label="Total" value={student.billing?.total ?? 'PHP 0.00'} />
                                    <Info label="Paid" value={student.billing?.paid ?? 'PHP 0.00'} />
                                    <Info label="Balance" value={student.billing?.balance ?? 'PHP 0.00'} />
                                    <Info label="Status" value={student.billing?.status ?? '-'} />
                                </Panel>
                            </section>

                            <section className="sw-panel overflow-hidden">
                                <Table title="Class Schedule" columns={['Code', 'Subject', 'Units', 'Day', 'Time', 'Room', 'Faculty', 'Status']} rows={(student.enrollment?.subjects ?? []).map((subject) => {
                                    const schedule = subject.schedule?.[0] || {};
                                    return [subject.code, subject.name, subject.units, schedule.day ?? '-', schedule.time ?? '-', schedule.room ?? '-', schedule.faculty ?? '-', subject.status];
                                })} />
                            </section>

                            <section className="grid gap-4 lg:grid-cols-2">
                                <div className="sw-panel overflow-hidden"><Table title="Recent Attendance" columns={['Date', 'Subject', 'Status', 'Remarks']} rows={student.attendance.map((row) => [row.date, row.subject, row.status, row.remarks ?? '-'])} /></div>
                                <div className="sw-panel overflow-hidden"><Table title="Recent Grades" columns={['Subject', 'Period', 'Grade', 'Remarks']} rows={student.grades.map((row) => [row.subject, row.period, row.grade ?? '-', row.remarks ?? '-'])} /></div>
                            </section>
                        </>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function Summary({ title, value }) {
    return <div className="sw-panel p-4"><div className="text-xs font-bold uppercase tracking-wide text-slate-500">{title}</div><div className="mt-2 truncate text-lg font-black text-slate-900">{value}</div></div>;
}

function Panel({ title, children }) {
    return <div className="sw-panel p-5"><h3 className="text-base font-bold text-slate-900">{title}</h3><div className="mt-4 space-y-3">{children}</div></div>;
}

function Info({ label, value }) {
    return <div className="flex justify-between gap-4 border-b border-slate-100 pb-2 text-sm"><span className="text-slate-500">{label}</span><span className="text-right font-semibold text-slate-800">{value}</span></div>;
}

function Table({ title, columns, rows }) {
    return <div><div className="border-b border-slate-100 p-4 text-base font-bold text-slate-900">{title}</div><div className="overflow-x-auto"><table className="min-w-full text-sm"><thead className="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr>{columns.map((column) => <th key={column} className="px-4 py-3">{column}</th>)}</tr></thead><tbody>{rows.length ? rows.map((row, index) => <tr key={index} className="border-t">{row.map((cell, cellIndex) => <td key={cellIndex} className="px-4 py-3">{cell}</td>)}</tr>) : <tr><td colSpan={columns.length} className="px-4 py-8 text-center text-slate-500">No records found.</td></tr>}</tbody></table></div></div>;
}
