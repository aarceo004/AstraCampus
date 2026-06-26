import { Link } from '@inertiajs/react';

const groups = [
    {
        label: 'Inventory Reports',
        description: 'Stock, value, and replenishment',
        tabs: [
            { label: 'General Inventory', route: 'reports.inventory-balance' },
            { label: 'Low Stock', route: 'reports.low-stock' },
            { label: 'Out of Stock', route: 'reports.out-of-stock' },
        ],
    },
    {
        label: 'Sales and POS Reports',
        description: 'Profit, voids, and discounts',
        tabs: [
            { label: 'Sales Profit', route: 'reports.sales-profit' },
            { label: 'Void Sales', route: 'reports.void-sales' },
            { label: 'Discounts', route: 'reports.discounts' },
        ],
    },
];

export default function ReportTabs() {
    const activeGroup = groups.find((group) =>
        group.tabs.some((tab) => route().current(tab.route)),
    ) ?? groups[0];

    return (
        <div className="grid overflow-hidden rounded-md border border-gray-200 bg-white shadow-sm lg:grid-cols-[260px_1fr]">
            <div className="border-b border-gray-200 bg-gray-50 p-3 lg:border-b-0 lg:border-r">
                <div className="mb-2 px-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Report Groups
                </div>
                <div className="space-y-1">
                    {groups.map((group) => {
                        const active = group.label === activeGroup.label;

                        return (
                            <Link
                                key={group.label}
                                href={route(group.tabs[0].route)}
                                className={
                                    'block rounded-md px-3 py-2 transition ' +
                                    (active
                                        ? 'bg-gray-900 text-white shadow-sm'
                                        : 'text-gray-700 hover:bg-white hover:text-gray-900')
                                }
                            >
                                <span className="block text-sm font-semibold">{group.label}</span>
                                <span className={`mt-0.5 block text-xs ${active ? 'text-gray-300' : 'text-gray-500'}`}>
                                    {group.description}
                                </span>
                            </Link>
                        );
                    })}
                </div>
            </div>

            <div className="p-3">
                <div className="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    {activeGroup.label}
                </div>
                <div className="flex flex-wrap gap-2">
                    {activeGroup.tabs.map((tab) => (
                        <Link
                            key={tab.route}
                            href={route(tab.route)}
                            className={
                                'rounded-md border px-3 py-2 text-sm font-medium transition ' +
                                (route().current(tab.route)
                                    ? 'border-blue-700 bg-blue-700 text-white shadow-sm'
                                    : 'border-gray-200 bg-white text-gray-700 hover:border-blue-200 hover:bg-blue-50 hover:text-blue-800')
                            }
                        >
                            {tab.label}
                        </Link>
                    ))}
                </div>
            </div>
        </div>
    );
}
