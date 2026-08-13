import { PropsWithChildren, useRef } from 'react';
import { gsap, useGSAP, usePrefersReducedMotion } from '@/lib/gsap';

/**
 * Fade-up on scroll — a GSAP ScrollTrigger reveal with an optional stagger
 * delay, replacing the old IntersectionObserver + CSS-transition version.
 *
 * - Runs through `useGSAP` so the tween + ScrollTrigger revert on unmount.
 * - `gsap.from` keeps the authored DOM as its target: with JavaScript
 *   disabled or `prefers-reduced-motion`, content simply stays visible.
 */
export default function Reveal({
    children,
    delay = 0,
    className = '',
}: PropsWithChildren<{ delay?: number; className?: string }>) {
    const reduced = usePrefersReducedMotion();
    const ref = useRef<HTMLDivElement>(null);

    useGSAP(
        () => {
            const el = ref.current;
            if (!el || reduced) {
                return;
            }

            gsap.from(el, {
                y: 20,
                autoAlpha: 0,
                duration: 0.65,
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
        <div ref={ref} className={className}>
            {children}
        </div>
    );
}
