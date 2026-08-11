import Modal from '@/Components/Modal';
import { api } from '@/lib/api';
import { loadStripe, type StripeEmbeddedCheckout } from '@stripe/stripe-js';
import { useEffect, useRef, useState } from 'react';

interface Props {
    show: boolean;
    /** POST target that returns { client_secret } (signed for public links). */
    endpoint: string;
    publishableKey: string;
    onClose: () => void;
}

/**
 * In-page Stripe Checkout (docs.stripe.com/checkout/embedded/quickstart):
 * creates an embedded Checkout Session server-side, then mounts the Payment
 * Element here so the payer never leaves the site. After the payment Stripe
 * redirects to payments.success, which settles through the same confirm()
 * flow as the hosted page.
 */
export default function StripeCheckoutModal({
    show,
    endpoint,
    publishableKey,
    onClose,
}: Props) {
    const containerRef = useRef<HTMLDivElement>(null);
    const checkoutRef = useRef<StripeEmbeddedCheckout | null>(null);
    // Keep the latest onClose without re-running the effect (parents often
    // pass a fresh closure each render).
    const onCloseRef = useRef(onClose);
    onCloseRef.current = onClose;
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!show) {
            return;
        }

        let cancelled = false;
        setLoading(true);
        setError(null);

        const start = async () => {
            try {
                const { client_secret } = await api<{ client_secret: string }>(
                    endpoint,
                    { method: 'POST' },
                );

                if (cancelled) return;

                const stripe = await loadStripe(publishableKey);
                if (!stripe || cancelled) return;

                const checkout = await stripe.createEmbeddedCheckoutPage({
                    clientSecret: client_secret,
                    onComplete: () => onCloseRef.current(),
                });

                if (cancelled) {
                    checkout.destroy();

                    return;
                }

                checkoutRef.current = checkout;
                if (containerRef.current) {
                    checkout.mount(containerRef.current);
                }
            } catch (e) {
                if (!cancelled) {
                    setError(
                        e instanceof Error
                            ? e.message
                            : 'Could not start the secure checkout. Please try again.',
                    );
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        };

        start();

        return () => {
            cancelled = true;
            checkoutRef.current?.destroy();
            checkoutRef.current = null;
        };
    }, [show, endpoint, publishableKey]);

    return (
        <Modal show={show} maxWidth="2xl" onClose={onClose}>
            <div className="p-6">
                <div className="mb-4 flex items-center justify-between">
                    <h3 className="text-base font-semibold text-gray-800">
                        Pay with card
                    </h3>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-md p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                    >
                        <svg
                            className="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            strokeWidth={2}
                            stroke="currentColor"
                        >
                            <path
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>

                {error ? (
                    <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {error}
                    </div>
                ) : (
                    <div className="min-h-[320px]">
                        {loading && (
                            <p className="py-10 text-center text-sm text-gray-500">
                                Loading secure checkout…
                            </p>
                        )}
                        <div ref={containerRef} />
                    </div>
                )}
            </div>
        </Modal>
    );
}
