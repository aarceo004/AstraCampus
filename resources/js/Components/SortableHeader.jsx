import { Link } from '@inertiajs/react';

export default function SortableHeader({
    routeName,
    filters,
    sort,
    currentSort,
    currentDirection,
    align = 'left',
    children,
}) {
    const active = currentSort === sort;
    const nextDirection = active && currentDirection === 'asc' ? 'desc' : 'asc';
    const textAlign = align === 'right' ? 'text-right' : 'text-left';
    const indicator = active ? (currentDirection === 'asc' ? '\u2191' : '\u2193') : '\u2195';

    return (
        <th className={`px-4 py-3 ${textAlign} text-xs font-semibold uppercase text-gray-500`}>
            <Link
                href={route(routeName, {
                    ...filters,
                    sort,
                    direction: nextDirection,
                })}
                preserveScroll
                className={
                    'inline-flex items-center gap-1 rounded-sm transition hover:text-gray-900 ' +
                    (align === 'right' ? 'justify-end' : 'justify-start')
                }
            >
                <span>{children}</span>
                <span
                    className={`text-sm leading-none ${active ? 'text-gray-700' : 'text-gray-300'}`}
                    aria-hidden="true"
                >
                    {indicator}
                </span>
            </Link>
        </th>
    );
}
