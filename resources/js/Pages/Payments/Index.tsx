import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import StripeCheckoutModal from '@/Components/StripeCheckoutModal';
import { Head, Link, router } from '@inertiajs/react';
import { api } from '@/lib/api';
import { useState } from 'react';
import { Invoice, PaginatedData } from '@/types';

interface PaymentOption {
    provider: string;
    label: string;
}

interface IndexProps {
    invoices: PaginatedData<Invoice>;
    outstanding: number;
    gatewayProvider: string;
    paymentOptions: {
        card?: PaymentOption;
        applepay?: PaymentOption;
    };
    stripePublishableKey: string | null;
    manualSelfServiceEnabled: boolean;
}

const statusBadge: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    paid: 'bg-green-100 text-green-800',
    overdue: 'bg-red-100 text-red-800',
    void: 'bg-gray-100 text-gray-700',
};

export default function Index({
    invoices,
    outstanding,
    gatewayProvider,
    paymentOptions,
    stripePublishableKey,
    manualSelfServiceEnabled,
}: IndexProps) {
    const [copiedId, setCopiedId] = useState<number | null>(null);
    const [stripeInvoice, setStripeInvoice] = useState<Invoice | null>(null);

    const pay = (invoice: Invoice, method?: string) => {
        // Stripe card payments open the in-page embedded checkout instead of
        // redirecting to the hosted page.
        if (
            method === 'card' &&
            paymentOptions.card?.provider === 'stripe' &&
            stripePublishableKey
        ) {
            setStripeInvoice(invoice);

            return;
        }

        router.post(
            route('payments.pay', invoice.id),
            method ? { method } : {},
            { preserveScroll: true },
        );
    };

    const copyLink = async (invoice: Invoice) => {
        try {
            const { url } = await api<{ url: string }>(
                route('payments.checkout-link', invoice.id),
                { method: 'POST' },
            );
            navigator.clipboard?.writeText(url);
            setCopiedId(invoice.id);
            window.setTimeout(() => setCopiedId(null), 2000);
        } catch {
            // Link could not be generated — leave the row untouched.
        }
    };

    const cardOption = paymentOptions.card;
    const applePayOption = paymentOptions.applepay;

    const isTestMode =
        gatewayProvider === 'manual' && manualSelfServiceEnabled;

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    My Payments
                </h2>
            }
        >
            <Head title="My Payments" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-6 rounded-lg bg-white p-6 shadow-sm">
                        <p className="text-xs font-medium uppercase tracking-wider text-gray-500">
                            Outstanding balance
                        </p>
                        <p className="mt-1 text-3xl font-semibold text-gray-900">
                            {outstanding.toLocaleString('en-US')} SAR
                        </p>
                        {isTestMode && (
                            <p className="mt-2 text-xs text-gray-400">
                                Test mode — payments are recorded directly
                                (no payment gateway configured yet).
                            </p>
                        )}
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Invoice
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Plan
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Amount
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Status
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Due
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {invoices.data.map((invoice) => (
                                    <tr key={invoice.id}>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm font-medium">
                                            <Link
                                                href={route(
                                                    'invoices.show',
                                                    invoice.id,
                                                )}
                                                className="font-semibold text-[var(--app-accent-hover)] transition hover:text-[var(--app-accent)]"
                                            >
                                                {invoice.invoice_number}
                                            </Link>
                                            {invoice.student && (
                                                <span className="block text-xs text-gray-400">
                                                    {invoice.student.first_name}{' '}
                                                    {invoice.student.last_name}
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {invoice.fee_plan?.name ?? '—'}
                                            {invoice.semester?.name && (
                                                <span className="block text-xs text-gray-400">
                                                    {invoice.semester.name}
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                            {Number(invoice.amount).toLocaleString('en-US')} SAR
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span
                                                className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${
                                                    statusBadge[invoice.status] ??
                                                    'bg-gray-100 text-gray-700'
                                                }`}
                                            >
                                                {invoice.status}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {invoice.due_date ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <span className="inline-flex items-center justify-end gap-2">
                                                <Link
                                                    href={route(
                                                        'invoices.show',
                                                        invoice.id,
                                                    )}
                                                    className="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-medium text-white/80 transition hover:bg-white/10 hover:text-white"
                                                >
                                                    <svg
                                                        className="h-3.5 w-3.5"
                                                        fill="none"
                                                        viewBox="0 0 24 24"
                                                        strokeWidth={2}
                                                        stroke="currentColor"
                                                    >
                                                        <path
                                                            strokeLinecap="round"
                                                            strokeLinejoin="round"
                                                            d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"
                                                        />
                                                        <path
                                                            strokeLinecap="round"
                                                            strokeLinejoin="round"
                                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                        />
                                                    </svg>
                                                    View invoice
                                                </Link>
                                                {invoice.status === 'pending' && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            copyLink(invoice)
                                                        }
                                                        className="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-medium text-white/80 transition hover:bg-white/10 hover:text-white"
                                                    >
                                                        {copiedId ===
                                                        invoice.id ? (
                                                            <svg
                                                                className="h-3.5 w-3.5"
                                                                fill="none"
                                                                viewBox="0 0 24 24"
                                                                strokeWidth={2}
                                                                stroke="currentColor"
                                                            >
                                                                <path
                                                                    strokeLinecap="round"
                                                                    strokeLinejoin="round"
                                                                    d="M4.5 12.75l6 6 9-13.5"
                                                                />
                                                            </svg>
                                                        ) : (
                                                            <svg
                                                                className="h-3.5 w-3.5"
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
                                                        )}
                                                        {copiedId === invoice.id
                                                            ? 'Copied!'
                                                            : 'Payment link'}
                                                    </button>
                                                )}
                                                {invoice.status === 'pending' &&
                                                    (cardOption || applePayOption ? (
                                                        <span className="inline-flex items-center gap-2">
                                                            {cardOption && (
                                                                <button
                                                                    onClick={() =>
                                                                        pay(
                                                                            invoice,
                                                                            'card',
                                                                        )
                                                                    }
                                                                    className="rounded-full bg-[var(--app-accent)] px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-black transition hover:bg-[var(--app-accent-hover)]"
                                                                >
                                                                    Pay by card
                                                                </button>
                                                            )}
                                                            {applePayOption && (
                                                                <button
                                                                    onClick={() =>
                                                                        pay(
                                                                            invoice,
                                                                            'applepay',
                                                                        )
                                                                    }
                                                                    className="rounded-full border border-white/10 bg-white/5 px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-white/80 transition hover:bg-white/10 hover:text-white"
                                                                >
                                                                    Apple Pay
                                                                </button>
                                                            )}
                                                        </span>
                                                    ) : manualSelfServiceEnabled ? (
                                                        <button
                                                            onClick={() =>
                                                                pay(invoice)
                                                            }
                                                            className="rounded-full bg-[var(--app-accent)] px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-black transition hover:bg-[var(--app-accent-hover)]"
                                                        >
                                                            Pay Now
                                                        </button>
                                                    ) : (
                                                        <span className="text-xs text-white/50">
                                                            Contact school to pay
                                                        </span>
                                                    ))}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                                {invoices.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No invoices found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={invoices.links} />
                        </div>
                    </div>
                </div>
            </div>

            {stripeInvoice && stripePublishableKey && (
                <StripeCheckoutModal
                    show={Boolean(stripeInvoice)}
                    endpoint={route(
                        'payments.stripe-checkout',
                        stripeInvoice.id,
                    )}
                    publishableKey={stripePublishableKey}
                    onClose={() => setStripeInvoice(null)}
                />
            )}
        </AuthenticatedLayout>
    );
}
