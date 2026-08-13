import { PropsWithChildren, useRef } from 'react';
import { gsap, useGSAP, usePrefersReducedMotion } from '@/lib/gsap';

/**
 * Scroll-driven cinema for the public hero — GSAP-powered.
 *
 * Both primitives are fully disabled under `prefers-reduced-motion` and run
 * through `useGSAP` so tweens + ScrollTriggers are auto-reverted when an
 * Inertia navigation unmounts the page.
 *
 * - Parallax — scrubbed translate/fade tied to the element's own document
 *   position. Larger `factor` = "closer" to the camera = more lag; the
 *   `power1.out` ease reproduces the original saturated-tanh feel (fast
 *   early, settling as the hero recedes).
 * - RevealOnScroll — reveals children with a staggered rise when they enter
 *   the viewport (`gsap.from` keeps the authored DOM state as the target).
 */

export { usePrefersReducedMotion };

export function Parallax({
    factor = 0.35,
    maxShift = 120,
    className = '',
    children,
}: PropsWithChildren<{ factor?: number; maxShift?: number; className?: string }>) {
    const reduced = usePrefersReducedMotion();
    const ref = useRef<HTMLDivElement>(null);

    useGSAP(
        () => {
            const el = ref.current;
            if (!el || reduced) {
                return;
            }

            // Scrub the element downward + fade as it travels past the top of
            // the viewport. The hero occupies the first viewport, so the
            // element's own travel distance is a clean proxy for page scroll.
            gsap.to(el, {
                y: maxShift * factor,
                opacity: 0.5,
                ease: 'power1.out',
                scrollTrigger: {
                    trigger: el,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true,
                },
            });
        },
        { scope: ref, dependencies: [reduced, factor, maxShift] },
    );

    return (
        <div ref={ref} className={`parallax ${className}`.trim()}>
            {children}
        </div>
    );
}

export function RevealOnScroll({
    children,
    className = '',
    delay = 0,
}: PropsWithChildren<{ className?: string; delay?: number }>) {
    const reduced = usePrefersReducedMotion();
    const ref = useRef<HTMLDivElement>(null);

    useGSAP(
        () => {
            const el = ref.current;
            if (!el || reduced) {
                return;
            }

            gsap.from(el, {
                y: 22,
                autoAlpha: 0,
                duration: 0.55,
                ease: 'power3.out',
                delay: delay / 1000,
                scrollTrigger: {
                    trigger: el,
                    start: 'top 88%',
                    toggleActions: 'play none none none',
                },
            });
        },
        { scope: ref, dependencies: [reduced, delay] },
    );

    return (
        <div ref={ref} className={`reveal-on-scroll ${className}`.trim()}>
            {children}
        </div>
    );
}
