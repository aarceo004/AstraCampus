import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Placeholder({ title, description }) {
    return (
        <AuthenticatedLayout header={<div><h2 className="text-xl font-semibold text-slate-800">{title}</h2><p className="mt-1 text-sm text-slate-500">{description}</p></div>}>
            <Head title={title} />
            <div className="py-8"><div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8"><section className="sw-panel p-8"><div className="text-sm font-bold uppercase tracking-wide text-blue-700">AstraCampus foundation</div><h1 className="mt-2 text-2xl font-black text-slate-900">{title} is ready for implementation.</h1><p className="mt-3 max-w-2xl text-sm leading-6 text-slate-600">The navigation, role access, and workspace shell are in place. The next delivery will add this module’s data model, transactions, validation, and reports from the FSD.</p></section></div></div>
        </AuthenticatedLayout>
    );
}
