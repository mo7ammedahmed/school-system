import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, Fragment, useState } from 'react';
import { PaginatedData } from '@/types';

interface AuditLogEntry {
    id: number;
    user_name: string | null;
    event: string;
    description: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string;
    user?: { name: string } | null;
}

interface AuditLogsProps {
    logs: PaginatedData<AuditLogEntry>;
    filters: { event: string; type: string; search: string; from: string; to: string };
    types: { value: string; label: string }[];
}

const eventBadge: Record<string, string> = {
    created: 'bg-emerald-100 text-emerald-800',
    updated: 'bg-blue-100 text-blue-800',
    paid: 'bg-indigo-100 text-indigo-800',
    deleted: 'bg-red-100 text-red-800',
};

const fmtValue = (value: unknown): string => {
    if (value === null || value === undefined) return '—';
    if (typeof value === 'boolean') return value ? 'true' : 'false';
    if (typeof value === 'object') return JSON.stringify(value);
    return String(value);
};

function ChangeList({ label, values }: { label: string; values: Record<string, unknown> | null }) {
    const entries = Object.entries(values ?? {});

    if (entries.length === 0) {
        return <p className="text-xs text-gray-400">{label}: none</p>;
    }

    return (
        <div className="min-w-0">
            <p className="text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                {label}
            </p>
            <dl className="mt-1 grid grid-cols-1 gap-x-6 gap-y-0.5 sm:grid-cols-2">
                {entries.map(([key, value]) => (
                    <div key={key} className="flex min-w-0 gap-2 text-xs">
                        <dt className="shrink-0 font-medium text-gray-500">{key}:</dt>
                        <dd className="truncate text-gray-700" title={fmtValue(value)}>
                            {fmtValue(value)}
                        </dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}

export default function Index({ logs, filters, types }: AuditLogsProps) {
    const { data, setData, get } = useForm({
        search: filters.search,
        event: filters.event,
        type: filters.type,
        from: filters.from,
        to: filters.to,
    });

    const [expanded, setExpanded] = useState<number | null>(null);

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        get(route('audit-logs.index'), { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Audit Log
                </h2>
            }
        >
            <Head title="Audit Log" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <form
                        onSubmit={applyFilters}
                        className="mb-4 flex flex-wrap items-end gap-4 rounded-lg bg-white p-4 shadow-sm"
                    >
                        <div className="min-w-40 flex-1">
                            <label htmlFor="audit-search" className="text-xs font-medium text-gray-500">
                                Search
                            </label>
                            <input
                                id="audit-search"
                                type="text"
                                value={data.search}
                                onChange={(e) => setData('search', e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters(e)}
                                placeholder="Description or user…"
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                        <div>
                            <label htmlFor="audit-event" className="text-xs font-medium text-gray-500">
                                Event
                            </label>
                            <select
                                id="audit-event"
                                value={data.event}
                                onChange={(e) => setData('event', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All events</option>
                                <option value="created">Created</option>
                                <option value="updated">Updated</option>
                                <option value="paid">Paid</option>
                                <option value="deleted">Deleted</option>
                            </select>
                        </div>
                        <div>
                            <label htmlFor="audit-type" className="text-xs font-medium text-gray-500">
                                Record type
                            </label>
                            <select
                                id="audit-type"
                                value={data.type}
                                onChange={(e) => setData('type', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All types</option>
                                {types.map((type) => (
                                    <option key={type.value} value={type.value}>
                                        {type.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="audit-from" className="text-xs font-medium text-gray-500">
                                From
                            </label>
                            <input
                                id="audit-from"
                                type="date"
                                value={data.from}
                                onChange={(e) => setData('from', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                        <div>
                            <label htmlFor="audit-to" className="text-xs font-medium text-gray-500">
                                To
                            </label>
                            <input
                                id="audit-to"
                                type="date"
                                value={data.to}
                                onChange={(e) => setData('to', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                        <button
                            type="submit"
                            className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-gray-700"
                        >
                            Filter
                        </button>
                        <div className="ml-auto flex items-center gap-2">
                            <a
                                href={route('audit-logs.export', {
                                    format: 'csv',
                                    ...filters,
                                })}
                                className="rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 transition hover:border-gray-400 hover:bg-gray-50"
                            >
                                Export CSV
                            </a>
                            <a
                                href={route('audit-logs.export', {
                                    format: 'pdf',
                                    ...filters,
                                })}
                                className="rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 transition hover:border-gray-400 hover:bg-gray-50"
                            >
                                Export PDF
                            </a>
                        </div>
                    </form>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        When
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Who
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Event
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        What changed
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        IP
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Details
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {logs.data.map((log) => (
                                    <Fragment key={log.id}>
                                        <tr key={log.id}>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                                {new Date(log.created_at).toLocaleString()}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                                {log.user?.name ?? log.user_name ?? 'System'}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                        eventBadge[log.event] ??
                                                        'bg-gray-100 text-gray-700'
                                                    }`}
                                                >
                                                    {log.event}
                                                </span>
                                            </td>
                                            <td className="max-w-md px-6 py-4 text-sm text-gray-700">
                                                {log.description}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-xs text-gray-400">
                                                {log.ip_address ?? '—'}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setExpanded(
                                                            expanded === log.id
                                                                ? null
                                                                : log.id,
                                                        )
                                                    }
                                                    className="font-medium text-indigo-600 hover:text-indigo-500"
                                                >
                                                    {expanded === log.id
                                                        ? 'Hide'
                                                        : 'View'}
                                                </button>
                                            </td>
                                        </tr>
                                        {expanded === log.id && (
                                            <tr key={`${log.id}-details`}>
                                                <td colSpan={6} className="bg-gray-50 px-6 py-4">
                                                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                                                        <ChangeList label="Before" values={log.old_values} />
                                                        <ChangeList label="After" values={log.new_values} />
                                                    </div>
                                                </td>
                                            </tr>
                                        )}
                                    </Fragment>
                                ))}
                                {logs.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No audit entries found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={logs.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
