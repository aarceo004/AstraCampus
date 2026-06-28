import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Parent({ account, students = [], cards }) {
    return (
        <AuthenticatedLayout header={<div><h2 className="text-xl font-semibold text-slate-800">Parent / Guardian Portal</h2><p className="mt-1 text-sm text-slate-500">Authorized guardian workspace for linked student records.</p></div>}>
            <Head title="Parent / Guardian Portal" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    <section className="overflow-hidden rounded-lg bg-gradient-to-br from-[#0a2342] via-[#1d4f91] to-[#2563a8] p-6 text-white shadow-storewise">
                        <div className="text-sm font-semibold text-blue-100">Signed in as {account.role}</div>
                        <h1 className="mt-2 text-3xl font-black tracking-tight">{account.name}</h1>
                        <p className="mt-2 max-w-2xl text-sm text-blue-100">
                            {students.length ? `${students.length} linked student record${students.length > 1 ? 's' : ''}` : 'This account is not yet linked to a guardian record.'}
                        </p>
                    </section>

                    {!students.length ? (
                        <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {cards.map((card) => (
                                <div key={card.title} className="sw-panel p-5">
                                    <div className="text-base font-bold text-slate-900">{card.title}</div>
                                    <p className="mt-2 text-sm leading-6 text-slate-500">{card.description}</p>
                                    <div className="mt-4 rounded-md bg-blue-50 px-3 py-2 text-xs font-bold uppercase tracking-wide text-blue-700">Ready for guardian linking</div>
                                </div>
                            ))}
                        </section>
                    ) : (
                        <section className="space-y-4">
                            {students.map((student) => (
                                <div key={student.id} className="sw-panel overflow-hidden">
                                    <div className="border-b border-slate-100 p-5">
                                        <div className="text-lg font-black text-slate-900">{student.name}</div>
                                        <div className="mt-1 text-sm text-slate-500">{student.student_no} - {student.status} - {student.enrollment?.term ?? 'No current term'}</div>
                                    </div>
                                    <div className="grid gap-4 p-5 md:grid-cols-4">
                                        <Summary title="Section" value={student.enrollment?.section ?? '-'} />
                                        <Summary title="Billing Balance" value={student.billing?.balance ?? 'PHP 0.00'} />
                                        <Summary title="Recent Attendance" value={student.attendance[0]?.status ?? '-'} />
                                        <Summary title="Latest Grade" value={student.grades[0]?.grade ?? '-'} />
                                    </div>
                                    <div className="grid gap-4 border-t border-slate-100 p-5 lg:grid-cols-2">
                                        <MiniTable title="Recent Attendance" columns={['Date', 'Subject', 'Status']} rows={student.attendance.slice(0, 5).map((row) => [row.date, row.subject, row.status])} />
                                        <MiniTable title="Recent Grades" columns={['Subject', 'Period', 'Grade']} rows={student.grades.slice(0, 5).map((row) => [row.subject, row.period, row.grade ?? '-'])} />
                                    </div>
                                </div>
                            ))}
                        </section>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function Summary({ title, value }) {
    return <div className="rounded-md bg-slate-50 p-4"><div className="text-xs font-bold uppercase tracking-wide text-slate-500">{title}</div><div className="mt-2 truncate text-lg font-black text-slate-900">{value}</div></div>;
}

function MiniTable({ title, columns, rows }) {
    return <div className="overflow-hidden rounded-md border border-slate-100"><div className="bg-slate-50 px-4 py-3 text-sm font-bold text-slate-800">{title}</div><table className="min-w-full text-sm"><thead className="text-left text-xs uppercase text-slate-500"><tr>{columns.map((column) => <th key={column} className="px-4 py-2">{column}</th>)}</tr></thead><tbody>{rows.length ? rows.map((row, index) => <tr key={index} className="border-t">{row.map((cell, cellIndex) => <td key={cellIndex} className="px-4 py-2">{cell}</td>)}</tr>) : <tr><td colSpan={columns.length} className="px-4 py-6 text-center text-slate-500">No records found.</td></tr>}</tbody></table></div>;
}
