import { Link } from '@inertiajs/react';
import CtaBand from '@/Components/Public/CtaBand';
import PageHero from '@/Components/Public/PageHero';
import PublicFooter from '@/Components/Public/PublicFooter';
import PublicNav from '@/Components/Public/PublicNav';
import PublicShell from '@/Components/Public/PublicShell';
import Reveal from '@/Components/Public/Reveal';
import SectionHeader from '@/Components/Public/SectionHeader';
import SeoHead from '@/Components/Public/SeoHead';
import StatsBand from '@/Components/Public/StatsBand';
import { PageProps, Program, ThemeSettings, WelcomeAssets } from '@/types';

export default function Programs({
    theme,
    assetUrls,
    programs,
}: PageProps<{
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    programs: Program[];
}>) {
    const isArabic = theme.lang === 'ar';
    const copy = isArabic
        ? {
              marker: 'المسار الأكاديمي',
              eyebrow: 'اختر المرحلة',
              title: 'تعليم يلتقي بالطالب اليوم ويهيئه لما بعده',
              body: 'كل مرحلة مبنية على أساس أكاديمي واضح، ودعم شخصي، وانتقال واثق إلى التحدي التالي.',
              classSingular: 'فصل',
              classPlural: 'فصول',
              emptyTitle: 'سيظهر المسار الأكاديمي هنا قريبًا',
              emptyBody: 'أضف الفصول والمراحل من لوحة المدرسة لنشرها تلقائيًا للعائلات.',
          }
        : {
              marker: 'Academic Pathway',
              eyebrow: 'Choose the Stage',
              title: 'An Education That Meets Them Now—and Prepares Them for What Comes Next',
              body: 'Each stage is built around a clear academic foundation, personal support, and a confident transition to the next challenge.',
              classSingular: 'class',
              classPlural: 'classes',
              emptyTitle: 'The Academic Pathway Will Appear Here Soon',
              emptyBody: 'Add classes and grade levels in the school portal to publish them automatically for families.',
          };

    return (
        <PublicShell theme={theme}>
            <SeoHead
                title={theme.programs_eyebrow || 'Programs'}
                ogTitle={`${theme.programs_eyebrow} — ${theme.school_name}`}
                description={theme.meta_description || theme.welcome_description}
                keywords={theme.meta_keywords}
                image={assetUrls.hero_image_path ?? assetUrls.logo_path}
                url={window.location.origin + window.location.pathname}
                siteName={theme.school_name}
            />

            <PublicNav theme={theme} assetUrls={assetUrls} active="programs" />

            <main id="public-main" tabIndex={-1}>
                <PageHero
                    eyebrow={theme.programs_eyebrow}
                    title={theme.programs_heading}
                    description={theme.programs_description}
                    theme={theme}
                    assetUrls={assetUrls}
                    marker={copy.marker}
                />

                <section className="public-section public-section-paper">
                    <div className="public-container">
                        <div className="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                            <SectionHeader
                                theme={theme}
                                eyebrow={copy.eyebrow}
                                title={copy.title}
                                description={copy.body}
                            />

                            {programs.length > 0 ? (
                                <div className="border-t border-[var(--public-ink)]/20">
                                    {programs.map((program, index) => (
                                        <Reveal key={program.name} delay={index * 55}>
                                            <Link
                                                href={route('programs.show', { grade: program.name })}
                                                className="public-program-link"
                                            >
                                                <span className="public-program-index" aria-hidden="true">
                                                    {String(index + 1).padStart(2, '0')}
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block font-[var(--public-font-display)] text-4xl font-medium leading-none text-[var(--public-ink)] sm:text-5xl">
                                                        {program.name}
                                                    </span>
                                                    <span className="mt-3 block font-[var(--public-font-utility)] text-xs uppercase tracking-[0.13em] text-[var(--public-ink)]/60">
                                                        {program.classes}{' '}
                                                        {program.classes === 1
                                                            ? copy.classSingular
                                                            : copy.classPlural}
                                                    </span>
                                                </span>
                                                <span className="public-program-arrow">
                                                    <svg
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        strokeWidth="1.7"
                                                        strokeLinecap="round"
                                                        strokeLinejoin="round"
                                                        className="h-5 w-5 rtl:rotate-180"
                                                        aria-hidden="true"
                                                    >
                                                        <path d="M5 12h14" />
                                                        <path d="m13 6 6 6-6 6" />
                                                    </svg>
                                                </span>
                                            </Link>
                                        </Reveal>
                                    ))}
                                </div>
                            ) : (
                                <Reveal>
                                    <div className="border-y border-[var(--public-ink)]/20 py-12">
                                        <h3 className="font-[var(--public-font-display)] text-4xl font-medium leading-none text-[var(--public-ink)]">
                                            {copy.emptyTitle}
                                        </h3>
                                        <p className="mt-5 max-w-lg text-base leading-relaxed text-[var(--public-ink)]/70">
                                            {copy.emptyBody}
                                        </p>
                                    </div>
                                </Reveal>
                            )}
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
