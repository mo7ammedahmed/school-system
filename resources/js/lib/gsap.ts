import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { useGSAP } from '@gsap/react';
import { useEffect, useState } from 'react';
import type { RefObject } from 'react';

/**
 * Shared GSAP core — register the plugin + React hook exactly once so every
 * consumer in the app talks to a single, configured instance.
 *
 * - `useGSAP` (from @gsap/react) handles scoping + auto-revert on unmount, so
 *   nothing leaks across Inertia navigations.
 * - ScrollTrigger is registered here; registerPlugin is idempotent.
 */
gsap.registerPlugin(useGSAP, ScrollTrigger);

export { gsap, ScrollTrigger, useGSAP };

/**
 * Reactive `prefers-reduced-motion` flag. GSAP animations should be skipped
 * (not just shortened) when this is true — content must never depend on
 * motion to be understood.
 */
export function usePrefersReducedMotion(): boolean {
    const [reduced, setReduced] = useState(
        () =>
            typeof window !== 'undefined' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    );

    useEffect(() => {
        const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
        const onChange = () => setReduced(mq.matches);
        mq.addEventListener('change', onChange);

        return () => mq.removeEventListener('change', onChange);
    }, []);

    return reduced;
}

/**
 * Reveal children with a staggered rise when they enter the viewport.
 *
 * Convenience wrapper around ScrollTrigger so page components can drop the
 * boilerplate:
 *
 *   useReveal(scopeRef, '[data-reveal]', { stagger: 0.08, y: 28 });
 *
 * - Elements are animated with `gsap.from` so the DOM keeps its authored
 *   (accessible) state; a zero-progress ScrollTrigger leaves content
 *   visible for users without JS or with reduced motion.
 * - Selectors are scoped to the passed element (per gsap-react: never target
 *   by selector without a scope).
 */
export function useReveal(
    scope: RefObject<HTMLElement | null> | HTMLElement | null,
    selector: string,
    vars: { y?: number; stagger?: number; duration?: number; ease?: string } = {},
) {
    const { y = 24, stagger = 0.08, duration = 0.8, ease = 'power3.out' } = vars;
    const reduced = usePrefersReducedMotion();

    useGSAP(
        () => {
            if (reduced) {
                return;
            }
            const root = typeof scope === 'object' && scope !== null && 'current' in scope
                ? scope.current
                : scope;
            if (!root) {
                return;
            }
            const targets = root.querySelectorAll(selector);
            if (targets.length === 0) {
                return;
            }
            gsap.from(targets, {
                y,
                autoAlpha: 0,
                duration,
                ease,
                stagger,
                scrollTrigger: {
                    trigger: root,
                    start: 'top 85%',
                    toggleActions: 'play none none none',
                },
            });
        },
        { scope, dependencies: [reduced, selector, y, stagger, duration, ease] },
    );
}

/**
 * Count a numeric value up from zero when it scrolls into view.
 * Renders with tabular-nums-friendly formatting; strings and non-finite
 * values pass through unchanged (callers guard with `isFinite`).
 */
export function useCountUp(
    ref: RefObject<HTMLElement | null>,
    value: number,
    options: { duration?: number; suffix?: string; ease?: string; format?: (v: number) => string } = {},
) {
    const { duration = 1.6, suffix = '', ease = 'power2.out', format } = options;
    const reduced = usePrefersReducedMotion();

    const render = (v: number) => (format ? format(v) : `${Math.round(v)}${suffix}`);

    useGSAP(
        () => {
            const el = ref.current;
            if (!el) {
                return;
            }
            if (reduced) {
                el.textContent = render(value);
                return;
            }
            const state = { v: 0 };
            const tween = gsap.to(state, {
                v: value,
                duration,
                ease,
                scrollTrigger: {
                    trigger: el,
                    start: 'top 90%',
                    once: true,
                },
                onUpdate: () => {
                    el.textContent = render(state.v);
                },
            });
        },
        { scope: ref, dependencies: [reduced, value, duration, suffix, ease, format] },
    );
}
