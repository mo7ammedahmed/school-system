import { Link } from '@inertiajs/react';
import { Fragment, ReactNode } from 'react';
import CampusScene from '@/Components/Public/CampusScene';
import CtaBand from '@/Components/Public/CtaBand';
import PublicFooter from '@/Components/Public/PublicFooter';
import PublicNav from '@/Components/Public/PublicNav';
import PublicShell from '@/Components/Public/PublicShell';
import Reveal from '@/Components/Public/Reveal';
import SectionHeader from '@/Components/Public/SectionHeader';
import SeoHead from '@/Components/Public/SeoHead';
import StatsBand from '@/Components/Public/StatsBand';
import { PageProps, Program, ThemeSettings, WelcomeAssets } from '@/types';

const Arrow = () => (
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
);

export default function Welcome({
    theme,
    assetUrls,
    programs,
}: PageProps<{
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    programs: Program[];
}>) {
    const isArabic = theme.lang === 'ar';
    const currentYear = new Date().getFullYear();
    const yearLabel = `${currentYear} / ${String(currentYear + 1).slice(-2)}`;

    const copy = isArabic
        ? {
              heroEyebrow: 'مدرسة النور · الرياض',
              programsAction: 'استكشف المراحل الدراسية',
              visitAction: 'خطط لزيارة المدرسة',
              admissionsOpen: 'القبول مفتوح للعام الدراسي',
              pathways: 'مسارات العائلة',
              stagesEyebrow: 'المراحل الدراسية',
              stagesTitle: 'رحلة تعليمية تنمو مع كل طالب',
              classes: 'فصول',
              viewAll: 'عرض جميع البرامج',
          }
        : {
              heroEyebrow: 'Al Noor School · Riyadh',
              programsAction: 'Explore Academic Programs',
              visitAction: 'Plan a Campus Visit',
              admissionsOpen: 'Admissions Open for',
              pathways: 'Family Pathways',
              stagesEyebrow: 'Academic Stages',
              stagesTitle: 'An Education That Grows With Every Student',
              classes: 'classes',
              viewAll: 'View All Programs',
          };

    const pathways = [
        {
            href: route('about'),
            eyebrow: theme.explore_card_1_eyebrow,
            title: theme.explore_card_1_title,
            body: theme.explore_card_1_body,
            icon: (
                <>
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
                </>
            ),
        },
        {
            href: route('programs'),
            eyebrow: theme.explore_card_2_eyebrow,
            title: theme.explore_card_2_title,
            body: theme.explore_card_2_body,
            icon: (
                <>
                    <path d="m12 3 10 5-10 5L2 8l10-5Z" />
                    <path d="m2 13 10 5 10-5" />
                    <path d="m2 18 10 5 10-5" />
                </>
            ),
        },
        {
            href: route('contact'),
            eyebrow: theme.explore_card_3_eyebrow,
            title: theme.explore_card_3_title,
            body: theme.explore_card_3_body,
            icon: (
                <>
                    <rect x="3" y="4" width="18" height="16" rx="1" />
                    <path d="m21 7-9 6-9-6" />
                </>
            ),
        },
    ];

    const exploreSection = theme.show_explore_section ? (
        <section id="explore" className="public-section public-section-paper scroll-mt-6">
            <div className="public-container">
                <div className="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                    <SectionHeader
                        theme={theme}
                        eyebrow={theme.explore_eyebrow || copy.pathways}
                        title={theme.explore_heading}
                        description={theme.explore_description}
                    />

                    <div className="border-t border-[var(--public-ink)]/20">
                        {pathways.map((pathway, index) => (
                            <Reveal key={pathway.title} delay={index * 70}>
                                <Link href={pathway.href} className="public-pathway-link">
                                    <span className="public-pathway-icon">
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="1.5"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            aria-hidden="true"
                                            className="h-6 w-6"
                                        >
                                            {pathway.icon}
                                        </svg>
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className="public-kicker text-[var(--public-ink)]/55">
                                            {pathway.eyebrow}
                                        </span>
                                        <span className="mt-2 block font-[var(--public-font-display)] text-3xl font-medium leading-none text-[var(--public-ink)] sm:text-4xl">
                                            {pathway.title}
                                        </span>
                                        <span className="mt-3 block max-w-xl text-base leading-relaxed text-[var(--public-ink)]/70">
                                            {pathway.body}
                                        </span>
                                    </span>
                                    <span className="public-pathway-arrow">
                                        <Arrow />
                                    </span>
                                </Link>
                            </Reveal>
                        ))}
                    </div>
                </div>

                {programs.length > 0 && (
                    <div className="mt-24 border-t border-[var(--public-ink)]/20 pt-10">
                        <div className="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                            <div>
                                <p className="public-kicker text-[var(--public-ink)]/55">
                                    {copy.stagesEyebrow}
                                </p>
                                <h3 className="mt-3 max-w-2xl font-[var(--public-font-display)] text-4xl font-medium leading-none text-[var(--public-ink)] sm:text-5xl">
                                    {copy.stagesTitle}
                                </h3>
                            </div>
                            <Link href={route('programs')} className="public-inline-link text-[var(--public-ink)]">
                                {copy.viewAll}
                                <Arrow />
                            </Link>
                        </div>

                        <div className="mt-10 grid gap-px bg-[var(--public-ink)]/15 sm:grid-cols-2 lg:grid-cols-3">
                            {programs.slice(0, 6).map((program) => (
                                <Link
                                    key={program.name}
                                    href={route('programs.show', { grade: program.name })}
                                    className="group bg-[var(--public-ivory)] p-6 transition-colors duration-200 hover:bg-white"
                                >
                                    <span className="block font-[var(--public-font-display)] text-3xl font-medium text-[var(--public-ink)]">
                                        {program.name}
                                    </span>
                                    <span className="mt-3 flex items-center justify-between gap-3 font-[var(--public-font-utility)] text-xs uppercase tracking-[0.14em] text-[var(--public-ink)]/60">
                                        {program.classes} {copy.classes}
                                        <span className="transition-transform duration-200 group-hover:translate-x-1 rtl:group-hover:-translate-x-1">
                                            <Arrow />
                                        </span>
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </section>
    ) : null;

    const order =
        Array.isArray(theme.welcome_section_order) && theme.welcome_section_order.length > 0
            ? theme.welcome_section_order
            : ['hero', 'explore', 'stats', 'cta'];

    const contentSections: Record<string, ReactNode> = {
        explore: exploreSection,
        stats: <StatsBand theme={theme} />,
        cta: <CtaBand theme={theme} />,
    };

    return (
        <PublicShell theme={theme}>
            <SeoHead
                title={theme.school_name}
                description={theme.meta_description || theme.welcome_description}
                keywords={theme.meta_keywords}
                image={assetUrls.hero_image_path ?? assetUrls.logo_path}
                url={window.location.origin + window.location.pathname}
                siteName={theme.school_name}
            />

            <PublicNav theme={theme} assetUrls={assetUrls} active="home" />

            <main id="public-main" tabIndex={-1}>
                <section className="public-home-hero" aria-labelledby="home-title">
                    <CampusScene theme={theme} assetUrls={assetUrls} />

                    <div className="public-home-hero-inner">
                        <div className="public-home-copy">
                            <p className="public-kicker text-[var(--public-brass)]">
                                <span className="h-px w-10 bg-[var(--public-brass)]" aria-hidden="true" />
                                {copy.heroEyebrow}
                            </p>
                            <h1 id="home-title" className="public-home-title">
                                <span>{theme.welcome_headline_1}</span>
                                <span className="text-[var(--public-brass)]">
                                    {theme.welcome_headline_2}
                                </span>
                                <span>{theme.welcome_headline_3}</span>
                            </h1>
                            {theme.welcome_description && (
                                <p className="public-home-lede">{theme.welcome_description}</p>
                            )}
                            <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                                <Link href={route('programs')} className="public-primary-button justify-center">
                                    {copy.programsAction}
                                    <Arrow />
                                </Link>
                                <Link href={route('contact')} className="public-ghost-button">
                                    {copy.visitAction}
                                </Link>
                            </div>
                        </div>

                        <aside className="public-home-aside" aria-label={copy.admissionsOpen}>
                            <div className="public-admissions-marker">
                                <span className="public-admissions-pulse" aria-hidden="true" />
                                <span>{copy.admissionsOpen}</span>
                                <strong>{yearLabel}</strong>
                            </div>

                            {theme.show_hero_stats && (
                                <div className="mt-8 grid grid-cols-3 gap-3 border-t border-white/15 pt-6">
                                    {[
                                        [theme.stat_students_value, theme.stat_students_label],
                                        [theme.stat_years_value, theme.stat_years_label],
                                        [theme.stat_pass_rate_value, theme.stat_pass_rate_label],
                                    ].map(([value, label]) => (
                                        <div key={label} className="min-w-0">
                                            <p className="font-[var(--public-font-display)] text-2xl font-semibold tabular-nums text-[var(--public-ivory)] sm:text-3xl">
                                                {value}
                                            </p>
                                            <p className="mt-1 break-words font-[var(--public-font-utility)] text-[10px] uppercase leading-relaxed tracking-[0.1em] text-white/60">
                                                {label}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </aside>

                        {theme.show_explore_section && (
                            <a href="#explore" className="public-scroll-link">
                                <span>{theme.scroll_cue}</span>
                                <span className="h-10 w-px bg-white/25" aria-hidden="true">
                                    <span className="block h-4 w-px bg-[var(--public-brass)]" />
                                </span>
                            </a>
                        )}
                    </div>
                </section>

                {order
                    .filter((key) => key !== 'hero')
                    .map((key) => {
                        const section = contentSections[key];
                        return section ? <Fragment key={key}>{section}</Fragment> : null;
                    })}
            </main>

            <PublicFooter theme={theme} assetUrls={assetUrls} />
        </PublicShell>
    );
}
