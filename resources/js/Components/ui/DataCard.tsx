import { ReactNode } from 'react';

export type DataCardTone = 'ok' | 'warn' | 'danger' | 'accent';

const toneVar: Record<DataCardTone, string> = {
    ok: 'var(--app-ok)',
    warn: 'var(--app-warn)',
    danger: 'var(--app-danger)',
    accent: 'var(--app-accent)',
};

/**
 * DataCard — the dashboard's structured data surface (design-system §8.2):
 * big number in warm-white, label in muted warm gray, small trend delta in a
 * functional tone. Elevated by a 1px hairline (--strip at 12% opacity) and a
 * gold signal rail — no boxy drop shadows.
 */
export default function DataCard({
    label,
    value,
    delta,
    tone = 'accent',
    icon,
}: {
    label: string;
    value: string | number;
    delta?: string;
    tone?: DataCardTone;
    icon?: ReactNode;
}) {
    const color = toneVar[tone];

    return (
        <article className="ui-data-card">
            <span
                aria-hidden="true"
                className="ui-data-card-rail"
                style={{ backgroundColor: color }}
            />
            <div className="ui-data-card-top">
                <span className="ui-data-card-label">{label}</span>
                {icon ? <span className="ui-data-card-icon">{icon}</span> : null}
            </div>
            <p className="ui-data-card-value" style={{ color }}>
                {value}
            </p>
            {delta ? (
                <p className="ui-data-card-delta" style={{ color }}>
                    {delta}
                </p>
            ) : null}
        </article>
    );
}
