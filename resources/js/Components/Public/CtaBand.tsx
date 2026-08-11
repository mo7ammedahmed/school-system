import { Link } from '@inertiajs/react';
import Reveal from '@/Components/Public/Reveal';
import { ThemeSettings } from '@/types';

export default function CtaBand({ theme }: { theme: ThemeSettings }) {
    if (!theme.show_cta_band) return null;

    const heading = theme.cta_heading.replace('{school_name}', theme.school_name);

    return (
        <section className="public-cta-band">
            <div className="public-container">
                <Reveal className="grid items-end gap-10 lg:grid-cols-[1fr_auto]">
                    <div>
                        {theme.cta_eyebrow && (
                            <p className="public-kicker text-[var(--public-ink)]/60">
                                <span className="h-px w-8 bg-[var(--public-ink)]/40" aria-hidden="true" />
                                {theme.cta_eyebrow}
                            </p>
                        )}
                        <h2 className="public-cta-title">{heading}</h2>
                        {theme.cta_body && (
                            <p className="mt-5 max-w-2xl text-lg leading-relaxed text-[var(--public-ink)]/75">
                                {theme.cta_body}
                            </p>
                        )}
                    </div>
                    <Link href={route('contact')} className="public-dark-button">
                        {theme.cta_text}
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            className="h-5 w-5 rtl:rotate-180"
                            aria-hidden="true"
                        >
                            <path d="M5 12h14" />
                            <path d="m13 6 6 6-6 6" />
                        </svg>
                    </Link>
                </Reveal>
            </div>
        </section>
    );
}
