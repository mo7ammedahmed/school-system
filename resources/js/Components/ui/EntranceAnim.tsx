import { PropsWithChildren } from 'react';

/**
 * EntranceAnim — the shared rise/fade entrance. The keyframes live in CSS and
 * are disabled under `prefers-reduced-motion`, so the component itself stays a
 * zero-JS wrapper. Use it on cinematic surfaces (public hero, dashboard
 * intro) — not on repeated data navigation, where re-triggering rise
 * animations is disruptive.
 */
export default function EntranceAnim({
    children,
    className = '',
    delay = 0,
}: PropsWithChildren<{ className?: string; delay?: number }>) {
    return (
        <div
            className={`entrance-rise ${className}`.trim()}
            style={delay ? { animationDelay: `${delay}ms` } : undefined}
        >
            {children}
        </div>
    );
}
