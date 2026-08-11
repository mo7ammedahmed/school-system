import { Link, usePage } from '@inertiajs/react';
import { PageProps, ThemeSettings, WelcomeAssets } from '@/types';

export default function PublicFooter({
    theme,
    assetUrls,
}: {
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
}) {
    const { props } = usePage<PageProps>();
    const user = props.auth?.user;
    const isArabic = theme.lang === 'ar';

    const contactLabels = isArabic
        ? { phone: 'الهاتف', email: 'البريد الإلكتروني', address: 'العنوان' }
        : { phone: 'Phone', email: 'Email', address: 'Campus' };

    const contactRows = [
        {
            label: contactLabels.phone,
            value: theme.school_phone,
            href: theme.school_phone ? `tel:${theme.school_phone.replace(/\s/g, '')}` : '',
        },
        {
            label: contactLabels.email,
            value: theme.school_email,
            href: theme.school_email ? `mailto:${theme.school_email}` : '',
        },
        { label: contactLabels.address, value: theme.school_address, href: '' },
    ].filter((row) => row.value);

    const exploreLinks = [
        [theme.nav_home || 'Home', route('welcome')],
        [theme.nav_about || 'About', route('about')],
        [theme.nav_programs || 'Programs', route('programs')],
        [theme.nav_contact || 'Contact', route('contact')],
        [
            user
                ? isArabic
                    ? 'لوحة التحكم'
                    : 'Portal'
                : isArabic
                  ? 'تسجيل الدخول'
                  : 'Log in',
            user ? route('dashboard') : route('login'),
        ],
    ];

    const year = new Intl.DateTimeFormat(isArabic ? 'ar-SA' : 'en', {
        year: 'numeric',
    }).format(new Date());

    return (
        <footer className="public-footer">
            <div className="public-container">
                <div className="public-footer-grid">
                    <div className="lg:col-span-5">
                        <div className="flex items-center gap-4">
                            {assetUrls.logo_path ? (
                                <img
                                    src={assetUrls.logo_path}
                                    alt=""
                                    width="48"
                                    height="48"
                                    loading="lazy"
                                    className="h-12 w-12 rounded-full object-cover"
                                />
                            ) : (
                                <span className="public-logo-mark h-12 w-12 text-base" aria-hidden="true">
                                    {theme.school_name.trim().charAt(0).toUpperCase() || 'S'}
                                </span>
                            )}
                            <div>
                                <p className="font-[var(--public-font-display)] text-2xl font-semibold text-[var(--public-ivory)]">
                                    {theme.school_name}
                                </p>
                                <p className="public-kicker mt-1 text-white/65">
                                    {theme.school_tagline}
                                </p>
                            </div>
                        </div>
                        <p className="mt-7 max-w-md text-base leading-relaxed text-white/60">
                            {theme.footer_about || theme.school_tagline}
                        </p>
                    </div>

                    <div className="lg:col-span-3 lg:col-start-7">
                        <p className="public-footer-heading">{theme.footer_explore_label}</p>
                        <ul className="mt-5 space-y-3">
                            {exploreLinks.map(([label, href]) => (
                                <li key={label}>
                                    <Link href={href} className="public-footer-link">
                                        {label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className="lg:col-span-3">
                        <p className="public-footer-heading">{theme.footer_contact_label}</p>
                        <ul className="mt-5 space-y-5">
                            {contactRows.length > 0 ? (
                                contactRows.map((row) => (
                                    <li key={row.label}>
                                        <p className="text-[10px] uppercase tracking-[0.22em] text-white/60">
                                            {row.label}
                                        </p>
                                        {row.href ? (
                                            <a href={row.href} className="public-footer-link mt-1 inline-block break-words">
                                                {row.value}
                                            </a>
                                        ) : (
                                            <p className="mt-1 text-sm leading-relaxed text-white/65">
                                                {row.value}
                                            </p>
                                        )}
                                    </li>
                                ))
                            ) : (
                                <li className="text-sm leading-relaxed text-white/65">
                                    {isArabic
                                        ? 'تواصل مع فريق القبول لبدء الرحلة.'
                                        : 'Contact admissions to begin the journey.'}
                                </li>
                            )}
                        </ul>
                    </div>
                </div>

                <div className="public-footer-bottom">
                    <p>© {year} {theme.school_name}</p>
                    <p>{isArabic ? 'التعلّم بثقة · النمو بهدف' : 'Learn with confidence · Grow with purpose'}</p>
                </div>
            </div>
        </footer>
    );
}
