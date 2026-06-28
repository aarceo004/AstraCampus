import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

function ImportProfileIcon({ profile }) {
    const paths = {
        students: (
            <>
                <path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                <path d="M9 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                <path d="M19 8v6m3-3h-6" />
            </>
        ),
        subjects: (
            <>
                <path d="M4 19.5V5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2" />
                <path d="M8 7h6M8 11h8" />
            </>
        ),
        sections: (
            <>
                <path d="M4 5h16v14H4V5Z" />
                <path d="M8 9h3M8 13h8M14 9h2" />
            </>
        ),
        faculty: (
            <>
                <path d="M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                <path d="M4 21a8 8 0 0 1 16 0" />
                <path d="M18 8h3m-1.5-1.5v3" />
            </>
        ),
    };

    return (
        <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <g stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
                {paths[profile] ?? paths.students}
            </g>
        </svg>
    );
}

export default function Index({ profiles, selectedProfile, preview, batches }) {
    const { errors = {} } = usePage().props;
    const [activeProfile, setActiveProfile] = useState(selectedProfile ?? profiles[0]?.key);
    const [applying, setApplying] = useState(false);
    const [previewPage, setPreviewPage] = useState(1);
    const previewRowsPerPage = 10;
    const activeProfileConfig = useMemo(
        () => profiles.find((profile) => profile.key === activeProfile),
        [activeProfile, profiles],
    );
    const previewPageCount = Math.max(1, Math.ceil((preview?.rows?.length ?? 0) / previewRowsPerPage));
    const previewRows = useMemo(() => {
        const rows = preview?.rows ?? [];
        const start = (previewPage - 1) * previewRowsPerPage;

        return rows.slice(start, start + previewRowsPerPage);
    }, [preview?.rows, previewPage]);
    const previewStart = preview?.rows?.length ? ((previewPage - 1) * previewRowsPerPage) + 1 : 0;
    const previewEnd = preview?.rows?.length ? Math.min(previewPage * previewRowsPerPage, preview.rows.length) : 0;
    const { data, setData, post, processing, reset } = useForm({
        profile: activeProfile,
        file: null,
    });

    useEffect(() => {
        setPreviewPage(1);
    }, [preview?.token]);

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
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Data Import</h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Select a profile, download the AstraCampus CSV template, preview validation, then apply clean rows.
                    </p>
                </div>
            }
        >
            <Head title="Data Import" />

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
                                            {previewRows.map((row) => (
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
                                    <div className="flex flex-col gap-3 border-t border-gray-200 px-4 py-3 text-sm text-gray-600 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            Showing {previewStart}-{previewEnd} of {preview.rows.length} preview row(s)
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <SecondaryButton
                                                type="button"
                                                disabled={previewPage <= 1}
                                                onClick={() => setPreviewPage((page) => Math.max(1, page - 1))}
                                            >
                                                Previous
                                            </SecondaryButton>
                                            <span className="px-2 text-xs font-bold uppercase tracking-wide text-gray-500">
                                                Page {previewPage} of {previewPageCount}
                                            </span>
                                            <SecondaryButton
                                                type="button"
                                                disabled={previewPage >= previewPageCount}
                                                onClick={() => setPreviewPage((page) => Math.min(previewPageCount, page + 1))}
                                            >
                                                Next
                                            </SecondaryButton>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {batches?.data?.length > 0 && (
                        <div className="rounded-md border border-gray-200 bg-white shadow-sm">
                            <div className="border-b border-gray-100 px-5 py-4">
                                <div className="text-sm font-bold uppercase tracking-wide text-blue-700">Import History</div>
                                <p className="mt-1 text-sm text-gray-500">Recent previews and confirmed imports for audit tracking.</p>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-gray-200">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Date</th>
                                            <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Profile</th>
                                            <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">File</th>
                                            <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Rows</th>
                                            <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                                            <th className="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">By</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-100 bg-white">
                                        {batches.data.map((batch) => (
                                            <tr key={batch.id}>
                                                <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{new Date(batch.created_at).toLocaleString()}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-sm font-semibold text-gray-800">{batch.profile}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{batch.filename}</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{batch.valid_rows} valid / {batch.invalid_rows} error</td>
                                                <td className="whitespace-nowrap px-4 py-3 text-sm">
                                                    <span className={(batch.status === 'Imported' ? 'bg-green-100 text-green-700' : batch.status === 'Has Errors' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700') + ' rounded-full px-2 py-1 text-xs font-bold'}>
                                                        {batch.status}
                                                    </span>
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-3 text-sm text-gray-600">{batch.creator?.name ?? '-'}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
