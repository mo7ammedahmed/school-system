import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

/**
 * GhostLink — the secondary CTA of the cinematic public design system:
 * a hairline-bordered link that warms to gold on hover. Complements Pill.
 */
export default function GhostLink({
    href,
    className = '',
    children,
}: PropsWithChildren<{ href: string; className?: string }>) {
    return (
        <Link href={href} className={`ui-ghost-link ${className}`.trim()}>
            {children}
        </Link>
    );
}
