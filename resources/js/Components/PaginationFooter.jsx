import { Link } from '@inertiajs/react';

export default function PaginationFooter({ paginator, label = 'records' }) {
    const hasPagination = (paginator.links ?? []).length > 3;

    return (
        <div className="flex flex-col gap-3 border-t border-gray-100 px-4 py-3 text-sm text-gray-600 sm:flex-row sm:items-center sm:justify-between">
            <div>
                Showing{' '}
                <span className="font-medium text-gray-900">{paginator.from ?? 0}</span>
                {' '}to{' '}
                <span className="font-medium text-gray-900">{paginator.to ?? 0}</span>
                {' '}of{' '}
                <span className="font-medium text-gray-900">{paginator.total ?? 0}</span>
                {' '}{label}
            </div>

            {hasPagination && (
                <div className="flex flex-wrap gap-2">
                    {paginator.links.map((link, index) => (
                        <Link
                            key={`${link.label}-${index}`}
                            href={link.url || '#'}
                            preserveScroll
                            className={
                                'rounded-md border px-3 py-1 text-sm ' +
                                (link.active
                                    ? 'border-gray-800 bg-gray-800 text-white'
                                    : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50') +
                                (!link.url ? ' pointer-events-none opacity-40' : '')
                            }
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}
