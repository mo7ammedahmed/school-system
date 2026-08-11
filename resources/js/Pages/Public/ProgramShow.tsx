import { Link } from '@inertiajs/react';
import CtaBand from '@/Components/Public/CtaBand';
import PageHero from '@/Components/Public/PageHero';
import PublicFooter from '@/Components/Public/PublicFooter';
import PublicNav from '@/Components/Public/PublicNav';
import PublicShell from '@/Components/Public/PublicShell';
import Reveal from '@/Components/Public/Reveal';
import SectionHeader from '@/Components/Public/SectionHeader';
import SeoHead from '@/Components/Public/SeoHead';
import {
    PageProps,
    ProgramClass,
    ProgramSubject,
    ThemeSettings,
    WelcomeAssets,
} from '@/types';

export default function ProgramShow({
    theme,
    assetUrls,
    grade,
    classes,
    subjects,
}: PageProps<{
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    grade: string;
    classes: ProgramClass[];
    subjects: ProgramSubject[];
}>) {
    const isArabic = theme.lang === 'ar';
    const numberFormatter = new Intl.NumberFormat(isArabic ? 'ar-SA' : 'en');
    const classCount = classes.length;
    const subjectCount = subjects.length;
    const totalSeats = classes.reduce((sum, schoolClass) => sum + schoolClass.capacity, 0);
    const enrolled = classes.reduce(
        (sum, schoolClass) => sum + schoolClass.students_count,
        0,
    );

    const classesHeading = theme.program_detail_classes_heading.replace('{grade}', grade);
    const subjectsHeading = theme.program_detail_subjects_heading.replace('{grade}', grade);
    const intro = theme.program_detail_intro
        .replace('{count}', String(classCount))
        .replace('{grade}', grade);

    const copy = isArabic
        ? {
              marker: 'تفاصيل البرنامج',
              classes: 'الفصول',
              subjects: 'المواد',
              seats: 'السعة الإجمالية',
              enrolled: 'الطلاب المسجلون',
              room: 'القاعة',
              capacity: 'السعة',
              subjectSpecialists: 'يقدمه فريق متخصص في المادة',
              noClasses: 'ستظهر تفاصيل الفصول هنا عند اكتمال الإعداد الأكاديمي.',
          }
        : {
              marker: 'Program Detail',
              classes: 'Classes',
              subjects: 'Subjects',
              seats: 'Total Capacity',
              enrolled: 'Students Enrolled',
              room: 'Room',
              capacity: 'capacity',
              subjectSpecialists: 'Led by our subject specialists',
              noClasses: 'Class details will appear once the academic setup is complete.',
          };

    const facts = [
        [numberFormatter.format(classCount), copy.classes],
        [numberFormatter.format(subjectCount), copy.subjects],
        [numberFormatter.format(totalSeats), copy.seats],
        [numberFormatter.format(enrolled), copy.enrolled],
    ];

    return (
        <PublicShell theme={theme}>
            <SeoHead
                title={grade}
                ogTitle={`${grade} — ${theme.school_name}`}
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
                    title={grade}
                    description={intro}
                    theme={theme}
                    assetUrls={assetUrls}
                    marker={copy.marker}
                />

                <section className="border-b border-white/10 bg-[var(--public-navy)] py-8">
                    <div className="public-container grid grid-cols-2 gap-px bg-white/15 lg:grid-cols-4">
                        {facts.map(([value, label]) => (
                            <div key={label} className="bg-[var(--public-navy)] px-4 py-5 sm:px-6">
                                <p className="font-[var(--public-font-display)] text-3xl font-medium tabular-nums text-[var(--public-brass)] sm:text-4xl">
                                    {value}
                                </p>
                                <p className="mt-1 font-[var(--public-font-utility)] text-[10px] uppercase tracking-[0.12em] text-white/65">
                                    {label}
                                </p>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="public-section public-section-paper">
                    <div className="public-container">
                        <Link href={route('programs')} className="public-inline-link text-[var(--public-ink)]">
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
                            {theme.all_programs}
                        </Link>

                        <div className="mt-14">
                            <SectionHeader
                                theme={theme}
                                eyebrow={theme.program_detail_classes_eyebrow}
                                title={classesHeading}
                            />
                        </div>

                        {classes.length > 0 ? (
                            <div className="mt-12 border-t border-[var(--public-ink)]/20">
                                {classes.map((schoolClass, index) => (
                                    <Reveal key={schoolClass.id} delay={index * 55}>
                                        <article className="public-class-row">
                                            <div>
                                                <h3 className="font-[var(--public-font-display)] text-3xl font-medium leading-none text-[var(--public-ink)] sm:text-4xl">
                                                    {schoolClass.name}
                                                </h3>
                                                <div className="mt-4 flex flex-wrap gap-x-6 gap-y-2 font-[var(--public-font-utility)] text-xs uppercase tracking-[0.1em] text-[var(--public-ink)]/60">
                                                    {schoolClass.room && (
                                                        <span>{copy.room}: {schoolClass.room}</span>
                                                    )}
                                                    <span>
                                                        {numberFormatter.format(schoolClass.students_count)} /{' '}
                                                        {numberFormatter.format(schoolClass.capacity)} {copy.capacity}
                                                    </span>
                                                </div>
                                            </div>

                                            {schoolClass.subjects.length > 0 ? (
                                                <ul className="space-y-3">
                                                    {schoolClass.subjects.map((subject) => (
                                                        <li
                                                            key={subject.subject_id}
                                                            className="grid gap-1 border-b border-[var(--public-ink)]/10 pb-3 text-base sm:grid-cols-[1fr_auto] sm:gap-6"
                                                        >
                                                            <span className="text-[var(--public-ink)]">
                                                                {subject.subject_name}
                                                                {subject.subject_code && (
                                                                    <span className="ms-2 font-[var(--public-font-utility)] text-xs text-[var(--public-ink)]/55">
                                                                        {subject.subject_code}
                                                                    </span>
                                                                )}
                                                            </span>
                                                            <span className="text-[var(--public-ink)]/65">
                                                                {subject.teacher_name || theme.to_be_assigned}
                                                            </span>
                                                        </li>
                                                    ))}
                                                </ul>
                                            ) : (
                                                <p className="text-base text-[var(--public-ink)]/65">
                                                    {theme.curriculum_coming_soon}
                                                </p>
                                            )}
                                        </article>
                                    </Reveal>
                                ))}
                            </div>
                        ) : (
                            <p className="mt-10 border-y border-[var(--public-ink)]/20 py-10 text-lg text-[var(--public-ink)]/70">
                                {copy.noClasses}
                            </p>
                        )}
                    </div>
                </section>

                {subjectCount > 0 && (
                    <section className="public-section public-section-dark">
                        <div className="public-container">
                            <SectionHeader
                                theme={theme}
                                eyebrow={theme.program_detail_subjects_eyebrow}
                                title={subjectsHeading}
                            />

                            <div className="mt-12 grid gap-px bg-white/15 sm:grid-cols-2 lg:grid-cols-3">
                                {subjects.map((subject, index) => (
                                    <Reveal key={subject.subject_id} delay={index * 50}>
                                        <article className="public-subject-card">
                                            <p className="public-kicker text-white/60">
                                                {subject.subject_code || copy.subjects}
                                            </p>
                                            <h3 className="mt-7 font-[var(--public-font-display)] text-3xl font-medium leading-none text-[var(--public-ivory)]">
                                                {subject.subject_name}
                                            </h3>
                                            <p className="mt-5 text-base leading-relaxed text-white/70">
                                                {subject.teachers.length > 0
                                                    ? subject.teachers.join(' · ')
                                                    : copy.subjectSpecialists}
                                            </p>
                                            <p className="mt-3 font-[var(--public-font-utility)] text-xs leading-relaxed text-white/55">
                                                {subject.class_names.join(' · ')}
                                            </p>
                                        </article>
                                    </Reveal>
                                ))}
                            </div>
                        </div>
                    </section>
                )}

                <CtaBand theme={theme} />
            </main>

            <PublicFooter theme={theme} assetUrls={assetUrls} />
        </PublicShell>
    );
}
