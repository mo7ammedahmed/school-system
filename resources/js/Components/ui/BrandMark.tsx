import { useId } from 'react';

/**
 * BrandMark — the Al Noor "light" glyph: a geometric lantern whose glow reads
 * as the school's name (Noor = light). Two-tone like the original mark:
 * a warm-gold gradient fill with bright "light" notches, so it pairs with the
 * hero video's glowing-portal subject. `useId` keeps the gradient defs unique
 * when the mark is rendered several times on one page (nav, dialog, footer).
 */
export default function BrandMark({
    className = '',
    label,
}: {
    className?: string;
    label?: string;
}) {
    const gradId = useId();

    return (
        <svg
            viewBox="0 0 40 40"
            fill="none"
            className={className}
            role={label ? 'img' : undefined}
            aria-label={label}
            aria-hidden={label ? undefined : true}
        >
            <defs>
                <linearGradient id={gradId} x1="6" y1="6" x2="34" y2="34" gradientUnits="userSpaceOnUse">
                    <stop stopColor="#f0d9a4" />
                    <stop offset="0.55" stopColor="#d9b463" />
                    <stop offset="1" stopColor="#b78f3f" />
                </linearGradient>
            </defs>

            {/* Lantern body */}
            <path
                d="M20 3.5 31.5 10.2v11.6c0 8-5.4 12.9-11.5 14.4-6.1-1.5-11.5-6.4-11.5-14.4V10.2L20 3.5Z"
                fill={`url(#${gradId})`}
                opacity="0.94"
            />
            {/* Crown + finial */}
            <path
                d="M14.5 10.2h11l-1.2-3.4h-8.6l-1.2 3.4Z"
                fill={`url(#${gradId})`}
                opacity="0.8"
            />
            <path d="M20 2.4v2.2" stroke="#f0d9a4" strokeWidth="1.6" strokeLinecap="round" />

            {/* Light notches */}
            <path d="M20 11.5 24.6 20 20 28.4 15.4 20 20 11.5Z" fill="#0a0806" opacity="0.82" />
            <path d="M20 14.2 22.8 20 20 25.8 17.2 20 20 14.2Z" fill="#fff7e6" opacity="0.95" />
            <path d="M13.8 21.6 16.4 21 15.2 25.4l-3.2 1.4 1.8-4.8Z" fill="#fff7e6" opacity="0.7" />
            <path d="M26.2 21.6 23.6 21l1.2 4.4 3.2 1.4-1.8-5.2Z" fill="#fff7e6" opacity="0.7" />

            {/* Base */}
            <path d="M15.8 34.2h8.4l1 2.6H14.8l1-2.6Z" fill={`url(#${gradId})`} opacity="0.8" />
        </svg>
    );
}
