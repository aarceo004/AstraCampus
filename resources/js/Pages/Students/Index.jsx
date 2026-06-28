import PaginationFooter from '@/Components/PaginationFooter';
import PrimaryButton from '@/Components/PrimaryButton';
import SortableHeader from '@/Components/SortableHeader';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Index({ students, filters }) {
    const { data, setData, get } = useForm({ search: filters.search || '' });

    const search = (event) => {
        event.preventDefault();
        get(route('students.index'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between">
                    <div>
                        <h2 className="text-xl font-semibold">Student Management</h2>
                        <p className="text-sm text-slate-500">Official student master records after admission conversion or direct encoding.</p>
                    </div>
                    <Link href={route('students.create')}>
                        <PrimaryButton>Add Student</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="Students" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 py-8">
                <form onSubmit={search} className="sw-panel flex gap-3 p-4">
                    <TextInput value={data.search} onChange={(event) => setData('search', event.target.value)} className="w-full" placeholder="Student no. or name" />
                    <PrimaryButton>Search</PrimaryButton>
                </form>

                <div className="sw-panel overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="min-w-full">
                            <thead className="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <SortableHeader routeName="students.index" filters={filters} sort="name" currentSort={filters.sort} currentDirection={filters.direction}>Student</SortableHeader>
                                    <SortableHeader routeName="students.index" filters={filters} sort="student_no" currentSort={filters.sort} currentDirection={filters.direction}>Student No.</SortableHeader>
                                    <th className="p-3">Contact</th>
                                    <SortableHeader routeName="students.index" filters={filters} sort="status" currentSort={filters.sort} currentDirection={filters.direction}>Status</SortableHeader>
                                    <th className="p-3"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {students.data.map((student) => (
                                    <tr key={student.id} className="border-t">
                                        <td className="p-3">
                                            <div className="flex items-center gap-3">
                                                {student.photo_url ? (
                                                    <img src={student.photo_url} className="h-10 w-10 rounded-full object-cover" alt="" />
                                                ) : (
                                                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-blue-50 font-bold text-blue-700">
                                                        {student.first_name[0]}{student.last_name[0]}
                                                    </div>
                                                )}
                                                <span className="font-semibold">{student.last_name}, {student.first_name}</span>
                                            </div>
                                        </td>
                                        <td className="p-3 text-sm">{student.student_no}</td>
                                        <td className="p-3 text-sm">{student.contact?.mobile_no || student.contact?.email || '-'}</td>
                                        <td className="p-3 text-sm">{student.status}</td>
                                        <td className="p-3 text-right">
                                            <Link className="font-bold text-blue-700" href={route('students.edit', student.id)}>Edit</Link>
                                        </td>
                                    </tr>
                                ))}
                                {students.data.length === 0 && (
                                    <tr>
                                        <td colSpan="5" className="p-8 text-center text-slate-500">No student records found.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <PaginationFooter paginator={students} label="students" />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
