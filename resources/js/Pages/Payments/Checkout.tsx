import FlashMessage from '@/Components/FlashMessage';
import GuestLayout from '@/Layouts/GuestLayout';
import StripeCheckoutModal from '@/Components/StripeCheckoutModal';
import { Head } from '@inertiajs/react';
import { useState } from 'react';

interface PaymentOption {
    provider: string;
    label: string;
}

interface CheckoutProps {
    invoice: {
        invoice_number: string;
        amount: number;
        due_date: string | null;
        student_name: string;
    };
    status: string;
    paymentOptions: {
        card?: PaymentOption;
        applepay?: PaymentOption;
    };
    stripePublishableKey: string | null;
    stripeCheckoutUrl: string | null;
}

export default function Checkout({
    invoice,
    status,
    paymentOptions,
    stripePublishableKey,
    stripeCheckoutUrl,
}: CheckoutProps) {
    const [showStripe, setShowStripe] = useState(false);
    const options = [
        paymentOptions.card && { method: 'card', label: 'Pay by card' },
        paymentOptions.applepay && { method: 'applepay', label: 'Apple Pay' },
    ].filter((o): o is { method: string; label: string } => Boolean(o));

    const paid = status === 'paid';
    const payable = status === 'pending';

    return (
        <GuestLayout>
            <Head title={`Pay ${invoice.invoice_number}`} />

            <FlashMessage />

            <div className="space-y-6">
                <div className="text-center">
                    <p className="text-xs font-medium uppercase tracking-widest text-[var(--app-fg-muted)]">
                        Secure payment link
                    </p>
                    <h2 className="mt-1 text-2xl font-semibold tracking-tight">
                        {invoice.invoice_number}
                    </h2>
                    <p className="mt-1 text-sm text-[var(--app-fg-muted)]">
                        {invoice.student_name}
                    </p>
                </div>

                <dl className="divide-y divide-white/10 rounded-2xl border border-white/10 bg-white/5">
                    <div className="flex items-center justify-between px-5 py-4">
                        <dt className="text-sm text-[var(--app-fg-muted)]">
                            Amount
                        </dt>
                        <dd className="text-xl font-semibold">
                            {invoice.amount.toLocaleString('en-US')} SAR
                        </dd>
                    </div>
                    {invoice.due_date && (
                        <div className="flex items-center justify-between px-5 py-4">
                            <dt className="text-sm text-[var(--app-fg-muted)]">
                                Due date
                            </dt>
                            <dd className="text-sm">{invoice.due_date}</dd>
                        </div>
                    )}
                    <div className="flex items-center justify-between px-5 py-4">
                        <dt className="text-sm text-[var(--app-fg-muted)]">
                            Status
                        </dt>
                        <dd className="text-sm font-medium capitalize">
                            {status}
                        </dd>
                    </div>
                </dl>

                {paid ? (
                    <div className="rounded-2xl border border-emerald-500/25 bg-emerald-500/10 px-5 py-4 text-center text-sm text-emerald-300">
                        This invoice has been paid. Thank you!
                    </div>
                ) : !payable ? (
                    <div className="rounded-2xl border border-amber-500/25 bg-amber-500/10 px-5 py-4 text-center text-sm text-amber-300">
                        This invoice is no longer payable. Please contact the
                        school.
                    </div>
                ) : options.length === 0 ? (
                    <div className="rounded-2xl border border-amber-500/25 bg-amber-500/10 px-5 py-4 text-center text-sm text-amber-300">
                        Online payment is not available yet. Please contact the
                        school to arrange payment.
                    </div>
                ) : (
                    <div className="space-y-3">
                        {options.map((option) =>
                            option.method === 'card' &&
                            paymentOptions.card?.provider === 'stripe' &&
                            stripePublishableKey ? (
                                <button
                                    key={option.method}
                                    type="button"
                                    onClick={() => setShowStripe(true)}
                                    className="w-full rounded-full bg-[var(--app-accent)] px-5 py-3 text-sm font-semibold uppercase tracking-widest text-black transition hover:bg-[var(--app-accent-hover)]"
                                >
                                    {option.label}
                                </button>
                            ) : (
                                <form
                                    key={option.method}
                                    method="post"
                                    action={window.location.href}
                                >
                                    <input
                                        type="hidden"
                                        name="method"
                                        value={option.method}
                                    />
                                    <button
                                        type="submit"
                                        className="w-full rounded-full bg-[var(--app-accent)] px-5 py-3 text-sm font-semibold uppercase tracking-widest text-black transition hover:bg-[var(--app-accent-hover)]"
                                    >
                                        {option.label}
                                    </button>
                                </form>
                            ),
                        )}
                        <p className="pt-1 text-center text-xs text-[var(--app-fg-muted)]">
                            {paymentOptions.card?.provider === 'stripe'
                                ? 'Stripe card payments open securely right on this page — no redirect needed.'
                                : 'You will be taken to the secure payment page — no account needed.'}
                        </p>
                    </div>
                )}
            </div>

            {showStripe && stripePublishableKey && stripeCheckoutUrl && (
                <StripeCheckoutModal
                    show={showStripe}
                    endpoint={stripeCheckoutUrl}
                    publishableKey={stripePublishableKey}
                    onClose={() => setShowStripe(false)}
                />
            )}
        </GuestLayout>
    );
}
