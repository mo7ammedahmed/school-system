import { useForm, usePage } from '@inertiajs/react';
import { FormEvent, useEffect } from 'react';
import PageHero from '@/Components/Public/PageHero';
import PublicFooter from '@/Components/Public/PublicFooter';
import PublicNav from '@/Components/Public/PublicNav';
import PublicShell from '@/Components/Public/PublicShell';
import Reveal from '@/Components/Public/Reveal';
import SectionHeader from '@/Components/Public/SectionHeader';
import SeoHead from '@/Components/Public/SeoHead';
import { PageProps, Program, ThemeSettings, WelcomeAssets } from '@/types';

interface LeadForm {
    name: string;
    email: string;
    phone: string;
    grade_level: string;
    message: string;
}

const ContactIcon = ({ type }: { type: 'phone' | 'email' | 'address' }) => (
    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.5"
        strokeLinecap="round"
        strokeLinejoin="round"
        className="h-5 w-5"
        aria-hidden="true"
    >
        {type === 'phone' ? (
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.13.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.45c.9.34 1.84.57 2.8.7A2 2 0 0 1 22 16.9Z" />
        ) : type === 'email' ? (
            <>
                <rect x="2" y="4" width="20" height="16" rx="1" />
                <path d="m22 7-10 6L2 7" />
            </>
        ) : (
            <>
                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                <circle cx="12" cy="10" r="3" />
            </>
        )}
    </svg>
);

export default function Contact({
    theme,
    assetUrls,
    programs,
}: PageProps<{
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    programs: Program[];
}>) {
    const { props } = usePage<PageProps>();
    const flash = props.flash;
    const isArabic = theme.lang === 'ar';

    const form = useForm<LeadForm>({
        name: '',
        email: '',
        phone: '',
        grade_level: '',
        message: '',
    });

    useEffect(() => {
        if (!form.isDirty || form.processing) return;

        const warnBeforeLeaving = (event: BeforeUnloadEvent) => {
            event.preventDefault();
        };

        window.addEventListener('beforeunload', warnBeforeLeaving);
        return () => window.removeEventListener('beforeunload', warnBeforeLeaving);
    }, [form.isDirty, form.processing]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('leads.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onError: (errors) => {
                const firstField = Object.keys(errors)[0];
                if (!firstField) return;

                requestAnimationFrame(() => {
                    document.querySelector<HTMLElement>(`[name="${firstField}"]`)?.focus();
                });
            },
        });
    };

    const copy = isArabic
        ? {
              marker: 'القبول والزيارة',
              contactLabels: { phone: 'الهاتف', email: 'البريد الإلكتروني', address: 'موقع المدرسة' },
              stepsEyebrow: 'ما الخطوة التالية؟',
              steps: [
                  ['01', 'تحدث معنا', 'شاركنا عمر الطالب والمرحلة التي تبحث عنها.'],
                  ['02', 'زر المدرسة', 'تعرف على البيئة التعليمية والتقِ بفريق القبول.'],
                  ['03', 'ابدأ التسجيل', 'سنوضح المستندات والمواعيد والخطوات التالية.'],
              ],
              formEyebrow: 'طلب القبول',
              formTitle: 'ابدأ محادثة مع فريقنا',
              formIntro: 'أرسل التفاصيل الأساسية وسيتواصل معك فريق القبول لمساعدتك في الخطوة المناسبة.',
              select: 'اختر المرحلة…',
              messagePlaceholder: 'أخبرنا عن اهتمامات الطالب أو أسئلتك…',
              namePlaceholder: 'اسم ولي الأمر…',
              emailPlaceholder: 'parent@example.com',
              phonePlaceholder: '+966 5x xxx xxxx',
              submit: 'إرسال طلب التواصل',
              sending: 'جارٍ إرسال الطلب…',
          }
        : {
              marker: 'Admissions & Visits',
              contactLabels: { phone: 'Phone', email: 'Email', address: 'Campus' },
              stepsEyebrow: 'What Happens Next',
              steps: [
                  ['01', 'Talk With Us', 'Tell us the student’s age and the stage you are considering.'],
                  ['02', 'Visit the Campus', 'See the learning environment and meet the admissions team.'],
                  ['03', 'Begin Enrollment', 'We will explain documents, timelines, and the next clear step.'],
              ],
              formEyebrow: 'Admissions Enquiry',
              formTitle: 'Start a Conversation With Our Team',
              formIntro: 'Share the essentials and our admissions team will help you choose the right next step.',
              select: 'Select a grade level…',
              messagePlaceholder: 'Tell us about the student’s interests or your questions…',
              namePlaceholder: 'Parent or guardian name…',
              emailPlaceholder: 'parent@example.com',
              phonePlaceholder: '+966 5x xxx xxxx',
              submit: 'Send Admissions Enquiry',
              sending: 'Sending Enquiry…',
          };

    const contactRows = [
        {
            type: 'phone' as const,
            label: copy.contactLabels.phone,
            value: theme.school_phone,
            href: theme.school_phone ? `tel:${theme.school_phone.replace(/\s/g, '')}` : '',
        },
        {
            type: 'email' as const,
            label: copy.contactLabels.email,
            value: theme.school_email,
            href: theme.school_email ? `mailto:${theme.school_email}` : '',
        },
        {
            type: 'address' as const,
            label: copy.contactLabels.address,
            value: theme.school_address,
            href: '',
        },
    ].filter((row) => row.value);

    const fieldClass = 'public-field';

    return (
        <PublicShell theme={theme}>
            <SeoHead
                title={theme.contact_eyebrow || 'Contact'}
                ogTitle={`${theme.contact_eyebrow} — ${theme.school_name}`}
                description={theme.meta_description || theme.welcome_description}
                keywords={theme.meta_keywords}
                image={assetUrls.hero_image_path ?? assetUrls.logo_path}
                url={window.location.origin + window.location.pathname}
                siteName={theme.school_name}
            />

            <PublicNav theme={theme} assetUrls={assetUrls} active="contact" />

            <main id="public-main" tabIndex={-1}>
                <PageHero
                    eyebrow={theme.contact_eyebrow}
                    title={theme.contact_heading}
                    description={theme.contact_description}
                    theme={theme}
                    assetUrls={assetUrls}
                    marker={copy.marker}
                />

                <section className="public-section public-section-paper">
                    <div className="public-container grid gap-16 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                        <div>
                            <SectionHeader
                                theme={theme}
                                eyebrow={theme.contact_eyebrow}
                                title={theme.contact_block_heading}
                                description={theme.contact_block_body}
                            />

                            {contactRows.length > 0 && (
                                <div className="mt-10 border-t border-[var(--public-ink)]/20">
                                    {contactRows.map((row) => (
                                        <div key={row.label} className="public-contact-row">
                                            <span className="public-feature-icon h-11 w-11">
                                                <ContactIcon type={row.type} />
                                            </span>
                                            <div className="min-w-0">
                                                <p className="public-kicker text-[var(--public-ink)]/55">
                                                    {row.label}
                                                </p>
                                                {row.href ? (
                                                    <a
                                                        href={row.href}
                                                        className="mt-1 inline-block break-words text-lg text-[var(--public-ink)] transition-colors duration-200 hover:text-[var(--public-navy)]"
                                                    >
                                                        {row.value}
                                                    </a>
                                                ) : (
                                                    <p className="mt-1 text-lg leading-relaxed text-[var(--public-ink)]">
                                                        {row.value}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            <div className="mt-14">
                                <p className="public-kicker text-[var(--public-ink)]/60">
                                    {copy.stepsEyebrow}
                                </p>
                                <ol className="mt-5 border-t border-[var(--public-ink)]/20">
                                    {copy.steps.map(([number, title, body]) => (
                                        <li key={number} className="grid grid-cols-[2rem_1fr] gap-4 border-b border-[var(--public-ink)]/15 py-5">
                                            <span className="font-[var(--public-font-utility)] text-xs tabular-nums text-[var(--public-ink)]/55">
                                                {number}
                                            </span>
                                            <span>
                                                <strong className="block font-[var(--public-font-display)] text-2xl font-medium text-[var(--public-ink)]">
                                                    {title}
                                                </strong>
                                                <span className="mt-1 block text-base leading-relaxed text-[var(--public-ink)]/68">
                                                    {body}
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ol>
                            </div>
                        </div>

                        <Reveal delay={100}>
                            <form onSubmit={submit} className="public-admissions-form" noValidate>
                                <p className="public-kicker text-[var(--public-brass)]">
                                    {copy.formEyebrow}
                                </p>
                                <h2 className="mt-4 font-[var(--public-font-display)] text-4xl font-medium leading-none text-[var(--public-ivory)] sm:text-5xl">
                                    {copy.formTitle}
                                </h2>
                                <p className="mt-5 max-w-xl text-base leading-relaxed text-white/70">
                                    {copy.formIntro}
                                </p>

                                {flash?.success && (
                                    <div
                                        role="status"
                                        aria-live="polite"
                                        className="mt-7 border border-emerald-300/30 bg-emerald-300/10 px-4 py-3 text-sm text-emerald-100"
                                    >
                                        {flash.success}
                                    </div>
                                )}

                                <div className="mt-8 grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label htmlFor="lead-name" className="public-field-label">
                                            {theme.form_name}
                                        </label>
                                        <input
                                            id="lead-name"
                                            name="name"
                                            type="text"
                                            autoComplete="name"
                                            required
                                            value={form.data.name}
                                            onChange={(event) => form.setData('name', event.target.value)}
                                            aria-invalid={Boolean(form.errors.name)}
                                            aria-describedby={form.errors.name ? 'lead-name-error' : undefined}
                                            className={fieldClass}
                                            placeholder={copy.namePlaceholder}
                                        />
                                        {form.errors.name && (
                                            <p id="lead-name-error" role="alert" className="public-field-error">
                                                {form.errors.name}
                                            </p>
                                        )}
                                    </div>
                                    <div>
                                        <label htmlFor="lead-email" className="public-field-label">
                                            {theme.form_email}
                                        </label>
                                        <input
                                            id="lead-email"
                                            name="email"
                                            type="email"
                                            inputMode="email"
                                            autoComplete="email"
                                            spellCheck={false}
                                            required
                                            value={form.data.email}
                                            onChange={(event) => form.setData('email', event.target.value)}
                                            aria-invalid={Boolean(form.errors.email)}
                                            aria-describedby={form.errors.email ? 'lead-email-error' : undefined}
                                            className={fieldClass}
                                            placeholder={copy.emailPlaceholder}
                                        />
                                        {form.errors.email && (
                                            <p id="lead-email-error" role="alert" className="public-field-error">
                                                {form.errors.email}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div className="mt-5 grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <label htmlFor="lead-phone" className="public-field-label">
                                            {theme.form_phone}
                                        </label>
                                        <input
                                            id="lead-phone"
                                            name="phone"
                                            type="tel"
                                            inputMode="tel"
                                            autoComplete="tel"
                                            value={form.data.phone}
                                            onChange={(event) => form.setData('phone', event.target.value)}
                                            aria-invalid={Boolean(form.errors.phone)}
                                            aria-describedby={form.errors.phone ? 'lead-phone-error' : undefined}
                                            className={fieldClass}
                                            placeholder={copy.phonePlaceholder}
                                        />
                                        {form.errors.phone && (
                                            <p id="lead-phone-error" role="alert" className="public-field-error">
                                                {form.errors.phone}
                                            </p>
                                        )}
                                    </div>
                                    <div>
                                        <label htmlFor="lead-grade" className="public-field-label">
                                            {theme.form_grade}
                                        </label>
                                        <select
                                            id="lead-grade"
                                            name="grade_level"
                                            autoComplete="off"
                                            value={form.data.grade_level}
                                            onChange={(event) => form.setData('grade_level', event.target.value)}
                                            aria-invalid={Boolean(form.errors.grade_level)}
                                            aria-describedby={form.errors.grade_level ? 'lead-grade-error' : undefined}
                                            className={fieldClass}
                                        >
                                            <option value="">{copy.select}</option>
                                            {programs.map((program) => (
                                                <option key={program.name} value={program.name}>
                                                    {program.name}
                                                </option>
                                            ))}
                                        </select>
                                        {form.errors.grade_level && (
                                            <p id="lead-grade-error" role="alert" className="public-field-error">
                                                {form.errors.grade_level}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div className="mt-5">
                                    <label htmlFor="lead-message" className="public-field-label">
                                        {theme.form_message}
                                    </label>
                                    <textarea
                                        id="lead-message"
                                        name="message"
                                        rows={5}
                                        autoComplete="off"
                                        value={form.data.message}
                                        onChange={(event) => form.setData('message', event.target.value)}
                                        aria-invalid={Boolean(form.errors.message)}
                                        aria-describedby={form.errors.message ? 'lead-message-error' : undefined}
                                        className={`${fieldClass} resize-y`}
                                        placeholder={copy.messagePlaceholder}
                                    />
                                    {form.errors.message && (
                                        <p id="lead-message-error" role="alert" className="public-field-error">
                                            {form.errors.message}
                                        </p>
                                    )}
                                </div>

                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="public-primary-button mt-7 w-full justify-center disabled:cursor-wait disabled:opacity-60"
                                >
                                    {form.processing ? copy.sending : copy.submit}
                                    {!form.processing && (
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
                                    )}
                                </button>
                            </form>
                        </Reveal>
                    </div>
                </section>
            </main>

            <PublicFooter theme={theme} assetUrls={assetUrls} />
        </PublicShell>
    );
}
