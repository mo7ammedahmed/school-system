import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { api } from '@/lib/api';
import type { Invoice, InvoiceStatus } from '@/types';
import { useState } from 'react';

interface ShowProps {
    invoice: Invoice & {
        created_at: string;
        student?: {
            id: number;
            first_name: string;
            last_name: string;
            student_number: string;
            guardian_phone?: string | null;
            address?: string | null;
            guardian?: {
                id: number;
                first_name: string;
                last_name: string;
                phone?: string | null;
                email?: string | null;
            } | null;
        } | null;
        semester?: { id: number; name: string } | null;
        fee_plan?: { id: number; name: string; description?: string | null } | null;
    };
    school: {
        name: string;
        tagline: string;
        phone: string;
        email: string;
        address: string;
        logo_url: string | null;
        accent: string;
    };
    canManage: boolean;
    canShareLink: boolean;
    hijri: {
        issued: string | null;
        due: string | null;
    };
    zatca: {
        seller: string;
        registration_number: string;
        vat_rate: number;
        vat_amount: string;
        total_with_vat: string;
        timestamp: string;
        qr_svg: string;
    } | null;
}

const statusStyle: Record<InvoiceStatus, string> = {
    pending: 'bg-amber-400 text-[#5b3a00]',
    paid: 'bg-emerald-600 text-white',
    overdue: 'bg-rose-500 text-white',
    void: 'bg-zinc-400 text-white',
};

const methodLabel = (method: string) =>
    (
        {
            cash: 'Cash',
            bank_transfer: 'Bank transfer',
            manual: 'Manual (office)',
            stripe: 'Card (online)',
            card: 'Card (online)',
            paytabs: 'PayTabs (online)',
            moyasar: 'Moyasar (online)',
        } as Record<string, string>
    )[method] ?? method;

const fmtDate = (value?: string | null) => {
    if (!value) return '—';

    // Date-only strings (due_date) are parsed as local, not UTC, so the day
    // can never shift for users in negative time zones.
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        const [y, m, d] = value.split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-GB', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;

    return date.toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

const money = (value: string | number) =>
    `${Number(value).toLocaleString('en-US')} SAR`;

function Meta({
    label,
    value,
    sub,
}: {
    label: string;
    value?: string | null;
    sub?: string | null;
}) {
    if (!value) return null;

    return (
        <div>
            <p className="text-[11px] uppercase tracking-widest text-[#9ca3af]">
                {label}
            </p>
            <p className="mt-0.5 text-sm font-medium text-[#111827]">{value}</p>
            {sub && (
                <p className="text-[11px] text-[#9ca3af]">{sub}</p>
            )}
        </div>
    );
}

export default function Show({
    invoice,
    school,
    canManage,
    canShareLink,
    hijri,
    zatca,
}: ShowProps) {
    const student = invoice.student;
    const guardian = student?.guardian;
    const status = invoice.status as InvoiceStatus;
    const amount = Number(invoice.amount);
    const isPaid = status === 'paid';
    const [copied, setCopied] = useState(false);

    const copyPaymentLink = async () => {
        try {
            const { url } = await api<{ url: string }>(
                route('payments.checkout-link', invoice.id),
                { method: 'POST' },
            );
            navigator.clipboard?.writeText(url);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            // Link could not be generated — leave the button untouched.
        }
    };

    const planDescription = invoice.fee_plan?.description;
    const planLine = [
        invoice.fee_plan?.name ? `Tuition Fee — ${invoice.fee_plan.name}` : 'Tuition Fee',
        planDescription,
        invoice.semester?.name,
    ]
        .filter(Boolean)
        .join(' · ');

    const contactLines = [
        guardian ? `${guardian.first_name} ${guardian.last_name}` : null,
        guardian?.phone ?? student?.guardian_phone ?? null,
        guardian?.email ?? null,
        student?.address ?? null,
    ].filter(Boolean) as string[];

    return (
        <AuthenticatedLayout>
            <Head title={`Invoice ${invoice.invoice_number}`} />

            <div className="invoice-page mx-auto max-w-4xl">
                {/* Toolbar — hidden when printing (see .no-print in app.css). */}
                <div className="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
                    <span className="inline-flex flex-wrap items-center gap-2">
                        <Link
                            href={route(
                                canManage ? 'invoices.index' : 'payments.index',
                            )}
                            className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm text-white/80 transition hover:bg-white/10 hover:text-white"
                        >
                            <svg
                                className="h-4 w-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                strokeWidth={2}
                                stroke="currentColor"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"
                                />
                            </svg>
                            Back to {canManage ? 'ledger' : 'payments'}
                        </Link>
                        {canManage && (
                            <Link
                                href={route('invoices.edit', invoice.id)}
                                className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm text-white/80 transition hover:bg-white/10 hover:text-white"
                            >
                                <svg
                                    className="h-4 w-4"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    strokeWidth={2}
                                    stroke="currentColor"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"
                                    />
                                </svg>
                                Edit
                            </Link>
                        )}
                    </span>
                    <span className="inline-flex items-center gap-2">
                        {canShareLink && !isPaid && (
                            <button
                                type="button"
                                onClick={copyPaymentLink}
                                className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm text-white/80 transition hover:bg-white/10 hover:text-white"
                            >
                                <svg
                                    className="h-4 w-4"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    strokeWidth={2}
                                    stroke="currentColor"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"
                                    />
                                </svg>
                                {copied ? 'Copied!' : 'Payment link'}
                            </button>
                        )}
                        <a
                            href={route('invoices.pdf', invoice.id)}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm text-white/80 transition hover:bg-white/10 hover:text-white"
                        >
                            <svg
                                className="h-4 w-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                strokeWidth={2}
                                stroke="currentColor"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"
                                />
                            </svg>
                            Download PDF
                        </a>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-2 rounded-full bg-[var(--app-accent)] px-4 py-2 text-sm font-semibold text-black transition hover:bg-[var(--app-accent-hover)]"
                        >
                            <svg
                                className="h-4 w-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                strokeWidth={2}
                                stroke="currentColor"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5z"
                                />
                            </svg>
                            Print / Save PDF
                        </button>
                    </span>
                </div>

                {/* The paper document — light sheet on the dark canvas, driven
                    by the school's theme settings like the Decore-app invoices. */}
                <div
                    className="invoice-sheet"
                    style={{ borderTop: `4px solid ${school.accent}` }}
                >
                    <div className="p-6 sm:p-10">
                        {/* Header — school identity + invoice meta */}
                        <div className="flex flex-wrap items-start justify-between gap-6">
                            <div className="flex items-center gap-4">
                                {school.logo_url ? (
                                    <img
                                        src={school.logo_url}
                                        alt={school.name}
                                        className="h-14 w-auto"
                                    />
                                ) : (
                                    <div
                                        className="flex h-14 w-14 items-center justify-center rounded-2xl text-xl font-bold text-white"
                                        style={{ backgroundColor: school.accent }}
                                    >
                                        {school.name
                                            .split(/\s+/)
                                            .map((word) => word.charAt(0))
                                            .slice(0, 2)
                                            .join('')
                                            .toUpperCase()}
                                    </div>
                                )}
                                <div>
                                    <p className="text-xl font-bold text-[#111827]">
                                        {school.name}
                                    </p>
                                    {school.tagline && (
                                        <p className="text-sm text-[#6b7280]">
                                            {school.tagline}
                                        </p>
                                    )}
                                    {(school.phone ||
                                        school.email ||
                                        school.address) && (
                                        <div className="mt-1.5 space-y-0.5 text-xs text-[#6b7280]">
                                            {school.phone && <p>{school.phone}</p>}
                                            {school.email && <p>{school.email}</p>}
                                            {school.address && <p>{school.address}</p>}
                                        </div>
                                    )}
                                </div>
                            </div>
                            <div className="text-left sm:text-right">
                                <p className="text-[11px] uppercase tracking-widest text-[#6b7280]">
                                    Invoice
                                </p>
                                <p className="text-lg font-bold text-[#111827]">
                                    {invoice.invoice_number}
                                </p>
                                <span
                                    className={`mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wider ${
                                        statusStyle[status]
                                    }`}
                                >
                                    {status}
                                </span>
                            </div>
                        </div>

                        {/* Meta — billed-to vs invoice details */}
                        <div className="mt-8 grid gap-6 sm:grid-cols-2">
                            <div className="space-y-1">
                                <p className="text-[11px] uppercase tracking-widest text-[#6b7280]">
                                    Billed to
                                </p>
                                {student ? (
                                    <>
                                        <p className="font-semibold text-[#111827]">
                                            {student.first_name} {student.last_name}
                                        </p>
                                        <p className="text-sm text-[#4b5563]">
                                            Student № {student.student_number}
                                        </p>
                                        {contactLines.map((line) => (
                                            <p
                                                key={line}
                                                className="text-sm text-[#4b5563]"
                                            >
                                                {line}
                                            </p>
                                        ))}
                                    </>
                                ) : (
                                    <p className="text-sm text-[#4b5563]">—</p>
                                )}
                            </div>
                            <div className="grid grid-cols-2 gap-x-4 gap-y-3 sm:max-w-xs sm:ms-auto">
                                <Meta
                                    label="Issued"
                                    value={fmtDate(invoice.created_at)}
                                    sub={hijri?.issued ?? null}
                                />
                                <Meta
                                    label="Due date"
                                    value={fmtDate(invoice.due_date)}
                                    sub={hijri?.due ?? null}
                                />
                                <Meta
                                    label="Plan"
                                    value={invoice.fee_plan?.name ?? '—'}
                                />
                                <Meta
                                    label="Semester"
                                    value={invoice.semester?.name ?? '—'}
                                />
                                <Meta
                                    label="Paid"
                                    value={fmtDate(invoice.paid_at)}
                                />
                                {invoice.payment_method && (
                                    <Meta
                                        label="Method"
                                        value={methodLabel(invoice.payment_method)}
                                    />
                                )}
                            </div>
                        </div>

                        {/* Line items */}
                        <table className="mt-8 w-full text-sm">
                            <thead>
                                <tr className="border-b border-[#e5e7eb] text-left text-[11px] uppercase tracking-wider text-[#6b7280]">
                                    <th className="py-2 font-medium">
                                        Description
                                    </th>
                                    <th className="py-2 text-right font-medium">
                                        Amount
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr className="border-b border-[#e5e7eb]">
                                    <td className="py-3">
                                        <p className="font-medium text-[#111827]">
                                            {planLine}
                                        </p>
                                        {invoice.notes && (
                                            <p className="mt-1 text-xs text-[#6b7280]">
                                                {invoice.notes}
                                            </p>
                                        )}
                                    </td>
                                    <td className="py-3 text-right font-medium text-[#111827]">
                                        {money(invoice.amount)}
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        {/* Totals */}
                        <div className="mt-6 grid gap-6 sm:grid-cols-2">
                            <div className="text-sm text-[#4b5563]">
                                {isPaid ? (
                                    <>
                                        <p>
                                            Received via{' '}
                                            <span className="font-medium text-[#111827]">
                                                {invoice.payment_method
                                                    ? methodLabel(
                                                          invoice.payment_method,
                                                      )
                                                    : 'payment'}
                                            </span>
                                            {invoice.paid_at && (
                                                <>
                                                    {' '}
                                                    on{' '}
                                                    <span className="font-medium text-[#111827]">
                                                        {fmtDate(invoice.paid_at)}
                                                    </span>
                                                </>
                                            )}
                                            .
                                        </p>
                                        {invoice.gateway_ref && (
                                            <p className="mt-1 text-xs text-[#6b7280]">
                                                Reference: {invoice.gateway_ref}
                                            </p>
                                        )}
                                    </>
                                ) : (
                                    <p>
                                        {status === 'void'
                                            ? 'This invoice has been voided and is no longer payable.'
                                            : invoice.due_date
                                              ? `Please pay before ${fmtDate(invoice.due_date)}.`
                                              : 'Please pay at your earliest convenience.'}
                                    </p>
                                )}
                            </div>
                            <div className="space-y-2 rounded-xl bg-[#f9fafb] p-5 text-sm sm:ms-auto sm:w-64">
                                <div className="flex items-center justify-between text-[#4b5563]">
                                    <span>Amount</span>
                                    <span className="font-medium text-[#111827]">
                                        {money(invoice.amount)}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between text-[#4b5563]">
                                    <span>Paid</span>
                                    <span className="font-medium text-[#111827]">
                                        {isPaid ? money(invoice.amount) : '—'}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between border-t border-[#e5e7eb] pt-2 text-base font-semibold text-[#111827]">
                                    <span>Balance</span>
                                    <span
                                        style={{
                                            color: isPaid
                                                ? '#059669'
                                                : status === 'overdue'
                                                  ? '#e11d48'
                                                  : '#111827',
                                        }}
                                    >
                                        {isPaid
                                            ? money(0)
                                            : status === 'void'
                                              ? '—'
                                              : money(invoice.amount)}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {/* ZATCA Phase-1 e-invoice — QR + the five facts it
                            encodes. Rendered only when the school has
                            configured a VAT registration number. */}
                        {zatca && (
                            <div className="mt-8 flex flex-wrap items-stretch gap-5 rounded-xl border border-[#e5e7eb] bg-[#f9fafb] p-5">
                                <div
                                    className="zatca-qr shrink-0 self-center rounded-lg bg-white p-2 shadow-sm"
                                    dangerouslySetInnerHTML={{
                                        __html: zatca.qr_svg,
                                    }}
                                />
                                <div className="min-w-[240px] flex-1 text-sm text-[#4b5563]">
                                    <p className="text-[11px] uppercase tracking-widest text-[#6b7280]">
                                        ZATCA E-Invoice
                                    </p>
                                    <p className="mt-1 font-semibold text-[#111827]">
                                        {zatca.seller}
                                    </p>
                                    <dl className="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                                        <dt className="text-[#6b7280]">VAT Registration №</dt>
                                        <dd className="font-medium text-[#111827]">
                                            {zatca.registration_number}
                                        </dd>
                                        <dt className="text-[#6b7280]">Issued</dt>
                                        <dd className="font-medium text-[#111827]">
                                            {zatca.timestamp}
                                        </dd>
                                        <dt className="text-[#6b7280]">
                                            VAT (
                                            {zatca.vat_rate > 0
                                                ? `${zatca.vat_rate}%`
                                                : '0% — exempt'}
                                            )
                                        </dt>
                                        <dd className="font-medium text-[#111827]">
                                            {money(zatca.vat_amount)}
                                        </dd>
                                        <dt className="text-[#6b7280]">Total (incl. VAT)</dt>
                                        <dd className="font-medium text-[#111827]">
                                            {money(zatca.total_with_vat)}
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                        )}

                        {/* Footer */}
                        <div className="mt-10 border-t border-[#e5e7eb] pt-6 text-center">
                            <p className="font-semibold text-[#111827]">
                                Thank you for choosing {school.name}.
                            </p>
                            {school.tagline && (
                                <p className="mt-1 text-sm text-[#6b7280]">
                                    {school.tagline}
                                </p>
                            )}
                            <p className="mt-4 text-xs text-[#9ca3af]">
                                Generated on {fmtDate(new Date().toISOString())}{' '}
                                · {school.name} · School Management System
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
