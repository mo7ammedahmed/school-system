import {
    RecordsPageHeader,
    RecordsToolbar,
    SchoolDataTable,
    StatusBadge,
    TableEmptyState,
} from '@/Components/SchoolDataTable';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { api } from '@/lib/api';
import { Invoice, InvoiceSummary, PaginatedData, Student } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

interface IndexProps {
    invoices: PaginatedData<Invoice>;
    filters: { status: string; student_id: string };
    summary: InvoiceSummary;
    students: Student[];
}

const statusTone = {
    pending: 'warning',
    paid: 'success',
    overdue: 'danger',
    void: 'neutral',
} as const;

function money(value: number | string): string {
    return `${Number(value).toLocaleString('en-US')} SAR`;
}

function studentName(student?: Invoice['student']): string {
    if (!student) return 'Student unavailable';

    return `${student.first_name} ${student.last_name}`;
}

export default function Index({
    invoices,
    filters,
    summary,
    students,
}: IndexProps) {
    const canManage = usePage().props.can?.['invoices.manage'] ?? false;
    const canFinance = usePage().props.can?.['finance.view'] ?? false;
    const showActions = canManage || canFinance;
    const [markingId, setMarkingId] = useState<number | null>(null);
    const [method, setMethod] = useState('cash');
    const [notes, setNotes] = useState('');
    const [copiedId, setCopiedId] = useState<number | null>(null);
    const [copyErrorId, setCopyErrorId] = useState<number | null>(null);
    const hasFilters = Boolean(filters.status || filters.student_id);

    const summaryCards = [
        { label: 'Total billed', value: summary.total, tone: 'neutral' },
        { label: 'Collected', value: summary.paid, tone: 'success' },
        { label: 'Pending', value: summary.pending, tone: 'warning' },
        { label: 'Overdue', value: summary.overdue, tone: 'danger' },
    ] as const;

    const applyFilter = (key: 'status' | 'student_id', value: string) => {
        router.get(
            route('invoices.index'),
            { ...filters, [key]: value },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const clearFilters = () => {
        router.get(
            route('invoices.index'),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const exportParams: Record<string, string> = {};
    if (filters.status) exportParams.status = filters.status;
    if (filters.student_id) exportParams.student_id = filters.student_id;

    const markPaid = (invoice: Invoice) => {
        router.post(
            route('invoices.mark-paid', invoice.id),
            { payment_method: method, notes },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setMarkingId(null);
                    setNotes('');
                },
            },
        );
    };

    const copyLink = async (invoice: Invoice) => {
        setCopyErrorId(null);
        try {
            const { url } = await api<{ url: string }>(
                route('payments.checkout-link', invoice.id),
                { method: 'POST' },
            );

            if (!navigator.clipboard) {
                throw new Error('Clipboard is unavailable.');
            }

            await navigator.clipboard.writeText(url);
            setCopiedId(invoice.id);
            window.setTimeout(() => setCopiedId(null), 2000);
        } catch {
            setCopyErrorId(invoice.id);
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <RecordsPageHeader
                    eyebrow="Finance · Accounts receivable"
                    title="Invoices"
                    description="Track billed, collected, pending, and overdue school fees from a permission-aware finance ledger."
                    actions={
                        <>
                            {canManage && (
                                <Link
                                    href={route('invoices.create')}
                                    className="records-primary-action"
                                >
                                    <span aria-hidden="true">+</span>
                                    New invoice
                                </Link>
                            )}
                            <a
                                href={route('invoices.export', exportParams)}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="records-secondary-action"
                            >
                                Open PDF
                                <span aria-hidden="true">↗</span>
                            </a>
                        </>
                    }
                />
            }
        >
            <Head title="Invoices" />

            <div className="records-page mx-auto max-w-7xl">
                <section aria-labelledby="ledger-totals-title" className="mb-4">
                    <div className="mb-2 flex items-center justify-between gap-3">
                        <h2
                            id="ledger-totals-title"
                            className="text-sm font-medium text-white/75"
                        >
                            Full ledger totals
                        </h2>
                        <p className="text-xs text-white/35">
                            Totals cover all invoices, independent of filters.
                        </p>
                    </div>
                    <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        {summaryCards.map((card) => (
                            <article key={card.label} className="metric-card p-4">
                                <p className="text-[10px] font-semibold uppercase tracking-[0.15em] text-white/40">
                                    {card.label}
                                </p>
                                <p className="mt-2 text-xl font-semibold tabular-nums text-white">
                                    {money(card.value)}
                                </p>
                                <div className="mt-3">
                                    <StatusBadge tone={card.tone}>
                                        {card.label}
                                    </StatusBadge>
                                </div>
                            </article>
                        ))}
                    </div>
                </section>

                <RecordsToolbar
                    label="Invoice filters"
                    actions={
                        hasFilters ? (
                            <button
                                type="button"
                                onClick={clearFilters}
                                className="records-secondary-action"
                            >
                                Clear filters
                            </button>
                        ) : undefined
                    }
                >
                    <div className="records-filter-field">
                        <label htmlFor="status" className="form-label">
                            Status
                        </label>
                        <select
                            id="status"
                            value={filters.status ?? ''}
                            onChange={(event) =>
                                applyFilter('status', event.target.value)
                            }
                            className="mt-1 block w-full"
                        >
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                            <option value="overdue">Overdue</option>
                            <option value="void">Void</option>
                        </select>
                    </div>
                    <div className="records-filter-field" data-grow="true">
                        <label htmlFor="student_id" className="form-label">
                            Student
                        </label>
                        <select
                            id="student_id"
                            value={filters.student_id ?? ''}
                            onChange={(event) =>
                                applyFilter('student_id', event.target.value)
                            }
                            className="mt-1 block w-full"
                        >
                            <option value="">All students</option>
                            {students.map((student) => (
                                <option key={student.id} value={student.id}>
                                    {student.first_name} {student.last_name} ·{' '}
                                    {student.student_number}
                                </option>
                            ))}
                        </select>
                    </div>
                </RecordsToolbar>

                <SchoolDataTable
                    caption="Invoice ledger"
                    recordLabel={invoices.total === 1 ? 'invoice record' : 'invoice records'}
                    total={invoices.total}
                    pagination={invoices.links}
                    minWidthClassName="min-w-[76rem]"
                >
                    <thead>
                        <tr>
                            <th scope="col">Invoice</th>
                            <th scope="col">Student</th>
                            <th scope="col">Plan / semester</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Status</th>
                            <th scope="col">Due</th>
                            <th scope="col" className="text-end">
                                {showActions ? 'Actions' : 'Details'}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {invoices.data.map((invoice) => (
                            <tr key={invoice.id}>
                                <td className="whitespace-nowrap">
                                    <Link
                                        href={route('invoices.show', invoice.id)}
                                        className="school-table-primary text-[var(--app-accent-hover)] hover:text-[var(--app-accent)]"
                                    >
                                        {invoice.invoice_number}
                                    </Link>
                                </td>
                                <td className="whitespace-nowrap">
                                    <p className="school-table-primary">
                                        {studentName(invoice.student)}
                                    </p>
                                    <p className="school-table-secondary font-mono">
                                        {invoice.student?.student_number ?? '—'}
                                    </p>
                                </td>
                                <td className="whitespace-nowrap">
                                    <p>{invoice.fee_plan?.name ?? 'No fee plan'}</p>
                                    <p className="school-table-secondary">
                                        {invoice.semester?.name ?? 'No semester'}
                                    </p>
                                </td>
                                <td className="whitespace-nowrap font-semibold tabular-nums text-white">
                                    {money(invoice.amount)}
                                </td>
                                <td className="whitespace-nowrap">
                                    <StatusBadge tone={statusTone[invoice.status]}>
                                        {invoice.status}
                                    </StatusBadge>
                                    {invoice.payment_method && (
                                        <p className="school-table-secondary capitalize">
                                            via{' '}
                                            {invoice.payment_method.replace('_', ' ')}
                                        </p>
                                    )}
                                </td>
                                <td className="whitespace-nowrap tabular-nums">
                                    {invoice.due_date ?? 'Not set'}
                                </td>
                                <td className="whitespace-nowrap text-end align-top">
                                    {showActions ? (
                                        <span className="school-table-actions">
                                            {invoice.status === 'pending' && (
                                                <button
                                                    type="button"
                                                    onClick={() => copyLink(invoice)}
                                                    className="school-table-action text-[var(--app-warning)]"
                                                    aria-label={`Copy payment link for ${invoice.invoice_number}`}
                                                >
                                                    {copiedId === invoice.id
                                                        ? 'Copied'
                                                        : copyErrorId === invoice.id
                                                          ? 'Try again'
                                                          : 'Payment link'}
                                                </button>
                                            )}
                                            {canManage && (
                                                <Link
                                                    href={route(
                                                        'invoices.edit',
                                                        invoice.id,
                                                    )}
                                                    className="school-table-action"
                                                    aria-label={`Edit ${invoice.invoice_number}`}
                                                >
                                                    Edit
                                                </Link>
                                            )}
                                            {canManage &&
                                                invoice.status === 'pending' &&
                                                (markingId === invoice.id ? (
                                                    <span className="grid w-44 gap-1.5 rounded-xl border border-white/10 bg-black/40 p-2 text-start">
                                                        <label
                                                            htmlFor={`method-${invoice.id}`}
                                                            className="sr-only"
                                                        >
                                                            Payment method for{' '}
                                                            {invoice.invoice_number}
                                                        </label>
                                                        <select
                                                            id={`method-${invoice.id}`}
                                                            value={method}
                                                            onChange={(event) =>
                                                                setMethod(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="w-full text-xs"
                                                        >
                                                            <option value="cash">
                                                                Cash
                                                            </option>
                                                            <option value="bank_transfer">
                                                                Bank transfer
                                                            </option>
                                                            <option value="manual">
                                                                Manual
                                                            </option>
                                                        </select>
                                                        <input
                                                            type="text"
                                                            value={notes}
                                                            onChange={(event) =>
                                                                setNotes(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                            aria-label={`Payment notes for ${invoice.invoice_number}`}
                                                            placeholder="Notes (optional)"
                                                            className="w-full text-xs"
                                                        />
                                                        <span className="flex justify-end gap-1">
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    setMarkingId(
                                                                        null,
                                                                    );
                                                                    setNotes('');
                                                                }}
                                                                className="school-table-action"
                                                            >
                                                                Cancel
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    markPaid(
                                                                        invoice,
                                                                    )
                                                                }
                                                                className="school-table-action text-[var(--app-success)]"
                                                            >
                                                                Confirm
                                                            </button>
                                                        </span>
                                                    </span>
                                                ) : (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setMethod('cash');
                                                            setMarkingId(
                                                                invoice.id,
                                                            );
                                                        }}
                                                        className="school-table-action text-[var(--app-success)]"
                                                        aria-label={`Mark ${invoice.invoice_number} as paid`}
                                                    >
                                                        Mark paid
                                                    </button>
                                                ))}
                                        </span>
                                    ) : (
                                        <Link
                                            href={route(
                                                'invoices.show',
                                                invoice.id,
                                            )}
                                            className="school-table-action"
                                        >
                                            View
                                        </Link>
                                    )}
                                </td>
                            </tr>
                        ))}
                        {invoices.data.length === 0 && (
                            <TableEmptyState
                                colSpan={7}
                                title={
                                    hasFilters
                                        ? 'No invoices match these filters'
                                        : 'No invoices have been issued'
                                }
                                description={
                                    hasFilters
                                        ? 'Clear or adjust the filters to return to the full finance ledger.'
                                        : 'Issue the first invoice to begin tracking school fee collection.'
                                }
                                action={
                                    hasFilters ? (
                                        <button
                                            type="button"
                                            onClick={clearFilters}
                                            className="records-secondary-action"
                                        >
                                            Clear filters
                                        </button>
                                    ) : canManage ? (
                                        <Link
                                            href={route('invoices.create')}
                                            className="records-primary-action"
                                        >
                                            New invoice
                                        </Link>
                                    ) : undefined
                                }
                            />
                        )}
                    </tbody>
                </SchoolDataTable>
            </div>
        </AuthenticatedLayout>
    );
}
