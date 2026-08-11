import CtaBand from '@/Components/Public/CtaBand';
import PageHero from '@/Components/Public/PageHero';
import PublicFooter from '@/Components/Public/PublicFooter';
import PublicNav from '@/Components/Public/PublicNav';
import PublicShell from '@/Components/Public/PublicShell';
import Reveal from '@/Components/Public/Reveal';
import SeoHead from '@/Components/Public/SeoHead';
import StatsBand from '@/Components/Public/StatsBand';
import { PageProps, ThemeSettings, WelcomeAssets } from '@/types';

export default function About({
    theme,
    assetUrls,
}: PageProps<{
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
}>) {
    const isArabic = theme.lang === 'ar';
    const features = [
        {
            title: theme.about_feature_1_title,
            body: theme.about_feature_1_body,
            label: isArabic ? 'تعليم' : 'Learning',
            icon: (
                <>
                    <path d="M3 5.5 12 2l9 3.5L12 9 3 5.5Z" />
                    <path d="M6 7.2V14c0 1.8 2.7 3.2 6 3.2s6-1.4 6-3.2V7.2" />
                    <path d="M21 6v7" />
                </>
            ),
        },
        {
            title: theme.about_feature_2_title,
            body: theme.about_feature_2_body,
            label: isArabic ? 'مجتمع' : 'Community',
            icon: (
                <>
                    <circle cx="8.5" cy="8" r="3" />
                    <path d="M2.5 20c.7-3.7 2.8-5.5 6-5.5s5.3 1.8 6 5.5" />
                    <path d="M16 5.2a3 3 0 0 1 0 5.6M17.5 14.5c2.2.8 3.5 2.6 4 5.5" />
                </>
            ),
        },
        {
            title: theme.about_feature_3_title,
            body: theme.about_feature_3_body,
            label: isArabic ? 'مستقبل' : 'Future',
            icon: (
                <>
                    <circle cx="12" cy="12" r="9" />
                    <path d="m8.5 12 2.2 2.2 4.8-5" />
                </>
            ),
        },
    ];

    return (
        <PublicShell theme={theme}>
            <SeoHead
                title={theme.about_eyebrow || 'About'}
                ogTitle={`${theme.about_eyebrow} — ${theme.school_name}`}
                description={theme.meta_description || theme.welcome_description}
                keywords={theme.meta_keywords}
                image={assetUrls.hero_image_path ?? assetUrls.logo_path}
                url={window.location.origin + window.location.pathname}
                siteName={theme.school_name}
            />

            <PublicNav theme={theme} assetUrls={assetUrls} active="about" />

            <main id="public-main" tabIndex={-1}>
                <PageHero
                    eyebrow={theme.about_eyebrow}
                    title={theme.about_heading || theme.school_tagline}
                    description={theme.about_description}
                    theme={theme}
                    assetUrls={assetUrls}
                    marker={isArabic ? 'قصتنا ورسالتنا' : 'Our Story & Mission'}
                />

                <section className="public-section public-section-paper">
                    <div className="public-container">
                        <Reveal className="public-manifesto-grid">
                            <div>
                                <p className="public-kicker text-[var(--public-ink)]/60">
                                    <span className="h-px w-8 bg-[var(--public-brass)]" aria-hidden="true" />
                                    {theme.about_why_eyebrow}
                                </p>
                                <p className="mt-6 max-w-sm font-[var(--public-font-utility)] text-xs uppercase leading-relaxed tracking-[0.16em] text-[var(--public-ink)]/60">
                                    {isArabic
                                        ? 'بيئة تعليمية متكاملة تجمع المعرفة بالشخصية والمسؤولية.'
                                        : 'An integrated learning environment where knowledge, character, and responsibility grow together.'}
                                </p>
                            </div>
                            <div>
                                <h2 className="public-manifesto-title">
                                    {theme.about_why_heading}
                                </h2>
                                <p className="public-manifesto-copy">
                                    {theme.about_why_description}
                                </p>
                            </div>
                        </Reveal>

                        <div className="mt-20 grid gap-px bg-[var(--public-ink)]/20 lg:grid-cols-3">
                            {features.map((feature, index) => (
                                <Reveal key={feature.title} delay={index * 80}>
                                    <article className="public-feature-card">
                                        <div className="flex items-center justify-between gap-4">
                                            <span className="public-feature-icon">
                                                <svg
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="1.45"
                                                    strokeLinecap="round"
                                                    strokeLinejoin="round"
                                                    className="h-6 w-6"
                                                    aria-hidden="true"
                                                >
                                                    {feature.icon}
                                                </svg>
                                            </span>
                                            <span className="public-kicker text-[var(--public-ink)]/55">
                                                {feature.label}
                                            </span>
                                        </div>
                                        <h3 className="mt-10 font-[var(--public-font-display)] text-3xl font-medium leading-none text-[var(--public-ink)] sm:text-4xl">
                                            {feature.title}
                                        </h3>
                                        <p className="mt-5 text-base leading-relaxed text-[var(--public-ink)]/70">
                                            {feature.body}
                                        </p>
                                    </article>
                                </Reveal>
                            ))}
                        </div>
                    </div>
                </section>

                <StatsBand theme={theme} />
                <CtaBand theme={theme} />
            </main>

            <PublicFooter theme={theme} assetUrls={assetUrls} />
        </PublicShell>
    );
}
