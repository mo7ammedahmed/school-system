import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import { Head, Link, router } from '@inertiajs/react';
import { Lead, LeadStatus, PaginatedData } from '@/types';

interface IndexProps {
    leads: PaginatedData<Lead>;
    filters: { status: string };
    statuses: LeadStatus[];
    counts: Record<string, number>;
}

const statusBadge: Record<LeadStatus, string> = {
    new: 'bg-blue-100 text-blue-700',
    contacted: 'bg-yellow-100 text-yellow-700',
    converted: 'bg-green-100 text-green-700',
    closed: 'bg-gray-100 text-gray-500',
};

export default function Index({ leads, filters, statuses, counts }: IndexProps) {
    const filter = (status: string) => {
        router.get(
            route('leads.index'),
            status ? { status } : {},
            { preserveState: true, replace: true },
        );
    };

    const update = (lead: Lead, status: LeadStatus) => {
        router.put(route('leads.update', lead.id), { status }, { preserveScroll: true });
    };

    const remove = (lead: Lead) => {
        if (window.confirm(`Delete the lead from ${lead.name}?`)) {
            router.delete(route('leads.destroy', lead.id), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Enrollment Leads
                </h2>
            }
        >
            <Head title="Leads" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
                        {[
                            { key: 'new', label: 'New' },
                            { key: 'contacted', label: 'Contacted' },
                            { key: 'converted', label: 'Converted' },
                            { key: 'closed', label: 'Closed' },
                            { key: 'total', label: 'Total' },
                        ].map((item) => (
                            <div
                                key={item.key}
                                className="rounded-lg bg-white p-4 shadow-sm"
                            >
                                <p className="text-xs font-medium uppercase tracking-wider text-gray-500">
                                    {item.label}
                                </p>
                                <p className="mt-1 text-2xl font-semibold text-gray-900">
                                    {counts[item.key] ?? 0}
                                </p>
                            </div>
                        ))}
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-wrap items-center gap-2 border-b border-gray-200 px-6 py-4">
                            {['', ...statuses].map((status) => (
                                <button
                                    key={status || 'all'}
                                    type="button"
                                    onClick={() => filter(status)}
                                    className={`rounded-full px-3 py-1 text-xs font-medium transition ${
                                        filters.status === status
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                                    }`}
                                >
                                    {status ? status.charAt(0).toUpperCase() + status.slice(1) : 'All'}
                                </button>
                            ))}
                        </div>

                        {leads.data.length === 0 ? (
                            <p className="px-6 py-12 text-center text-sm text-gray-500">
                                No leads yet — submissions from the welcome page
                                appear here.
                            </p>
                        ) : (
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Name</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Contact</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Grade</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Received</th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                        <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Actions</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 bg-white">
                                    {leads.data.map((lead) => (
                                        <tr key={lead.id}>
                                            <td className="px-6 py-3">
                                                <p className="text-sm font-medium text-gray-900">{lead.name}</p>
                                                {lead.message && (
                                                    <p className="max-w-xs truncate text-xs text-gray-400">{lead.message}</p>
                                                )}
                                            </td>
                                            <td className="px-6 py-3 text-sm text-gray-600">
                                                <p>{lead.email}</p>
                                                {lead.phone && <p className="text-xs text-gray-400">{lead.phone}</p>}
                                            </td>
                                            <td className="px-6 py-3 text-sm text-gray-600">{lead.grade_level || '—'}</td>
                                            <td className="whitespace-nowrap px-6 py-3 text-sm text-gray-500">
                                                {new Date(lead.created_at).toLocaleDateString()}
                                            </td>
                                            <td className="px-6 py-3">
                                                <select
                                                    value={lead.status}
                                                    onChange={(e) =>
                                                        update(lead, e.target.value as LeadStatus)
                                                    }
                                                    className={`rounded-full border-0 px-3 py-1 text-xs font-medium ${statusBadge[lead.status]}`}
                                                >
                                                    {statuses.map((s) => (
                                                        <option key={s} value={s}>
                                                            {s.charAt(0).toUpperCase() + s.slice(1)}
                                                        </option>
                                                    ))}
                                                </select>
                                            </td>
                                            <td className="px-6 py-3 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => remove(lead)}
                                                    className="rounded-md px-2 py-1 text-xs font-medium text-red-600 transition hover:bg-red-50"
                                                >
                                                    Delete
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}

                        {leads.last_page > 1 && (
                            <div className="flex items-center justify-between border-t border-gray-200 px-6 py-3 text-sm text-gray-600">
                                <span>
                                    Page {leads.current_page} of {leads.last_page}
                                </span>
                                <div className="flex gap-2">
                                    {leads.links
                                        .filter((l) => l.url)
                                        .map((l) => (
                                            <Link
                                                key={l.label}
                                                href={l.url!}
                                                className={`rounded-md px-2.5 py-1 ${
                                                    l.active
                                                        ? 'bg-indigo-600 text-white'
                                                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                                                }`}
                                                preserveScroll
                                            >
                                                {l.label}
                                            </Link>
                                        ))}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
