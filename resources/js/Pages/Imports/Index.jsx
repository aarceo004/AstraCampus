import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';

function ImportProfileIcon({ profile }) {
    const paths = {
        categories: (
            <>
                <path d="M4 5h7v7H4V5Z" />
                <path d="M13 5h7v7h-7V5Z" />
                <path d="M4 14h7v5H4v-5Z" />
                <path d="M13 14h7v5h-7v-5Z" />
            </>
        ),
        products: (
            <>
                <path d="M6 8l6-4 6 4v8l-6 4-6-4V8Z" />
                <path d="M6 8l6 4 6-4" />
                <path d="M12 12v8" />
            </>
        ),
        'product-costs': (
            <>
                <path d="M12 4v16" />
                <path d="M16 8.5c0-1.4-1.5-2.5-4-2.5s-4 1.1-4 2.5 1.5 2.3 4 2.8 4 1.4 4 2.9-1.5 2.8-4 2.8-4-1.2-4-2.8" />
            </>
        ),
    };

    return (
        <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <g stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
                {paths[profile] ?? paths.products}
            </g>
        </svg>
    );
}

export default function Index({ profiles, selectedProfile, preview }) {
    const { errors = {} } = usePage().props;
    const [activeProfile, setActiveProfile] = useState(selectedProfile ?? profiles[0]?.key);
    const [applying, setApplying] = useState(false);
    const activeProfileConfig = useMemo(
        () => profiles.find((profile) => profile.key === activeProfile),
        [activeProfile, profiles],
    );
    const { data, setData, post, processing, reset } = useForm({
        profile: activeProfile,
        file: null,
    });

    const selectProfile = (profileKey) => {
        setActiveProfile(profileKey);
        setData('profile', profileKey);
        reset('file');
    };

    const submitPreview = (event) => {
        event.preventDefault();

        post(route('imports.preview'), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    const applyImport = () => {
        router.post(route('imports.apply'), {
            profile: preview.profile,
            token: preview.token,
        }, {
            preserveScroll: true,
            onStart: () => setApplying(true),
            onFinish: () => setApplying(false),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Master File Import</h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Select an import profile, download the sample CSV, then preview and apply validated rows.
                    </p>
                </div>
            }
        >
            <Head title="Master File Import" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
                    <InputError message={errors.import} />

                    <div className="grid gap-4 lg:grid-cols-3">
                        {profiles.map((profile) => {
                            const active = activeProfile === profile.key;

                            return (
                                <button
                                    key={profile.key}
                                    type="button"
                                    onClick={() => selectProfile(profile.key)}
                                    className={
                                        'rounded-md border bg-white p-5 text-left shadow-sm transition ' +
                                        (active
                                            ? 'border-blue-500 ring-2 ring-blue-100'
                                            : 'border-gray-200 hover:border-blue-200 hover:shadow')
                                    }
                                >
                                    <div className="flex items-start justify-between gap-4">
                                        <div>
                                            <div className="text-xs font-bold uppercase tracking-wide text-blue-600">Import Profile</div>
                                            <div className="mt-2 text-lg font-bold text-gray-900">{profile.label}</div>
                                        </div>
                                        <div className={
                                            'flex h-11 w-11 items-center justify-center rounded-md ' +
                                            (active ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500')
                                        }>
                                            <ImportProfileIcon profile={profile.key} />
                                        </div>
                                    </div>
                                    <p className="mt-3 min-h-10 text-sm leading-5 text-gray-500">{profile.description}</p>
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        {profile.headers.map((header) => (
                                            <span key={header} className="rounded-full bg-gray-100 px-2 py-1 text-[11px] font-semibold text-gray-600">
                                                {header}
                                            </span>
                                        ))}
                                    </div>
                                </button>
                            );
                        })}
                    </div>

                    <form onSubmit={submitPreview} className="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                        <div className="grid gap-4 lg:grid-cols-[1fr_auto] lg:items-end">
                            <div>
                                <div className="text-sm font-semibold text-gray-900">{activeProfileConfig?.label} CSV File</div>
                                <p className="mt-1 text-sm text-gray-500">
                                    Use the sample format to avoid header and column validation errors.
                                </p>
                                <input
                                    type="file"
                                    accept=".csv,text/csv"
                                    onChange={(event) => setData('file', event.target.files?.[0] ?? null)}
                                    className="mt-3 block w-full rounded-md border border-gray-300 text-sm text-gray-700 file:mr-4 file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-gray-700 hover:file:bg-gray-200"
                                />
                                <InputError message={errors.file} className="mt-2" />
                                <InputError message={errors.profile} className="mt-2" />
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <a
                                    href={route('imports.sample', activeProfile)}
                                    className="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50"
                                >
                                    Download Sample
                                </a>
                                <PrimaryButton disabled={processing || !data.file}>Preview File</PrimaryButton>
                            </div>
                        </div>
                    </form>

                    {preview && (
                        <div className="space-y-4 rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                            <div className="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                <div>
                                    <div className="text-xs font-bold uppercase tracking-wide text-blue-600">Preview Result</div>
                                    <h3 className="mt-1 text-lg font-bold text-gray-900">{preview.filename}</h3>
                                    <p className="mt-1 text-sm text-gray-500">
                                        {preview.summary.total} row(s), {preview.summary.valid} valid, {preview.summary.invalid} with error(s).
                                    </p>
                                </div>
                                <PrimaryButton
                                    type="button"
                                    onClick={applyImport}
                                    disabled={applying || preview.summary.invalid > 0 || preview.summary.valid === 0}
                                >
                                    Apply Import
                                </PrimaryButton>
                            </div>

                            {preview.missing_headers.length > 0 && (
                                <div className="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                                    Missing required header(s): {preview.missing_headers.join(', ')}
                                </div>
                            )}

                            {preview.rows.length > 0 && (
                                <div className="overflow-x-auto rounded-md border border-gray-200">
                                    <table className="min-w-full divide-y divide-gray-200">
                                        <thead className="bg-gray-50">
                                            <tr>
                                                <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Row</th>
                                                <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                                                {preview.headers.map((header) => (
                                                    <th key={header} className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">
                                                        {header}
                                                    </th>
                                                ))}
                                                <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Errors</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100 bg-white">
                                            {preview.rows.map((row) => (
                                                <tr key={row.row_number} className={row.status === 'Error' ? 'bg-red-50/60' : ''}>
                                                    <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{row.row_number}</td>
                                                    <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                        <span className={
                                                            'rounded-full px-2 py-1 text-xs font-bold ' +
                                                            (row.status === 'Valid'
                                                                ? 'bg-green-100 text-green-700'
                                                                : 'bg-red-100 text-red-700')
                                                        }>
                                                            {row.status}
                                                        </span>
                                                    </td>
                                                    {preview.headers.map((header) => (
                                                        <td key={header} className="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                                            {row.data[header] || '-'}
                                                        </td>
                                                    ))}
                                                    <td className="min-w-72 px-4 py-3 text-sm text-red-700">
                                                        {row.errors.length > 0 ? row.errors.join(' ') : '-'}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
