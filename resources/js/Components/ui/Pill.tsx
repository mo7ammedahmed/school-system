import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

/**
 * Pill — the primary CTA of the cinematic public design system: white fill,
 * warm-black text, radius 999px, optical translateY centering. Renders an
 * Inertia Link when given an href, otherwise a button.
 */
export default function Pill({
    href,
    onClick,
    type = 'button',
    className = '',
    children,
    ariaLabel,
    disabled = false,
}: PropsWithChildren<{
    href?: string;
    onClick?: () => void;
    type?: 'button' | 'submit';
    className?: string;
    ariaLabel?: string;
    disabled?: boolean;
}>) {
    const classes = `ui-pill ${className}`.trim();

    if (href) {
        return (
            <Link href={href} className={classes} aria-label={ariaLabel}>
                {children}
            </Link>
        );
    }

    return (
        <button
            type={type}
            onClick={onClick}
            className={classes}
            aria-label={ariaLabel}
            disabled={disabled}
        >
            {children}
        </button>
    );
}
