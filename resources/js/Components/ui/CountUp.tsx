import { useMemo, useRef } from 'react';
import { useCountUp } from '@/lib/gsap';

/**
 * CountUp — animated numeric value that counts from zero when it scrolls
 * into view (GSAP). Pass-through for non-numeric copy: strings without a
 * leading number render statically, so "98%", "1,200+", "—" all behave.
 *
 * Comma-grouped numbers keep their grouping while counting, via the
 * en-US toLocaleString formatter.
 */

interface ParsedValue {
    number: number | null;
    suffix: string;
    grouped: boolean;
}

function parseValue(value: string | number): ParsedValue {
    const s = String(value);
    const match = s.match(/^\s*(-?[\d,]+(?:\.\d+)?)(.*)$/);
    if (!match) {
        return { number: null, suffix: s, grouped: false };
    }
    const number = parseFloat(match[1].replace(/,/g, ''));
    if (!Number.isFinite(number)) {
        return { number: null, suffix: s, grouped: false };
    }
    return {
        number,
        suffix: match[2],
        grouped: match[1].includes(','),
    };
}

export default function CountUp({
    value,
    className,
}: {
    value: string | number;
    className?: string;
}) {
    const ref = useRef<HTMLSpanElement>(null);
    const parsed = useMemo(() => parseValue(value), [value]);

    useCountUp(ref, parsed.number ?? 0, {
        suffix: parsed.suffix,
        format: parsed.grouped
            ? (v) => `${Math.round(v).toLocaleString('en-US')}${parsed.suffix}`
            : undefined,
    });

    if (parsed.number === null) {
        return <span className={className}>{value}</span>;
    }

    return <span ref={ref} className={className}>{value}</span>;
}
