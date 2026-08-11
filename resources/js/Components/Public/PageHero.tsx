import { Link } from '@inertiajs/react';
import CampusScene from '@/Components/Public/CampusScene';
import { ThemeSettings, WelcomeAssets } from '@/types';

export default function PageHero({
    eyebrow,
    title,
    description,
    theme,
    assetUrls,
    marker,
}: {
    eyebrow: string;
    title: string;
    description: string;
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    marker?: string;
}) {
    const isArabic = theme.lang === 'ar';

    return (
        <section
            className="public-page-hero"
            aria-labelledby="public-page-title"
        >
            <CampusScene theme={theme} assetUrls={assetUrls} compact />

            <div className="public-page-hero-inner">
                <div className="max-w-4xl">
                    <Link href={route('welcome')} className="public-back-link">
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            className="h-4 w-4 rtl:rotate-180"
                            aria-hidden="true"
                        >
                            <path d="M19 12H5" />
                            <path d="m11 18-6-6 6-6" />
                        </svg>
                        {theme.back_to_home}
                    </Link>

                    <p className="public-kicker mt-10 text-[var(--public-brass)]">
                        {eyebrow}
                    </p>
                    <h1 id="public-page-title" className="public-page-title">
                        {title}
                    </h1>
                    {description && (
                        <p className="public-page-lede">{description}</p>
                    )}
                </div>

                <div className="public-page-marker" aria-hidden="true">
                    <span>{marker ?? (isArabic ? 'بوابة المدرسة' : 'School gateway')}</span>
                    <span className="h-px flex-1 bg-white/20" />
                    <span>{theme.school_name}</span>
                </div>
            </div>
        </section>
    );
}
