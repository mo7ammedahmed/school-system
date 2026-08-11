import {
    Dialog,
    DialogBackdrop,
    DialogPanel,
    DialogTitle,
} from '@headlessui/react';
import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { PageProps, ThemeSettings, WelcomeAssets } from '@/types';

export type PublicPageKey = 'home' | 'about' | 'programs' | 'contact';

const fallbackLogo = (schoolName: string) => (
    <span className="public-logo-mark" aria-hidden="true">
        {schoolName.trim().charAt(0).toUpperCase() || 'S'}
    </span>
);

export default function PublicNav({
    theme,
    assetUrls,
    active,
}: {
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    active: PublicPageKey;
}) {
    const { props } = usePage<PageProps>();
    const user = props.auth?.user;
    const [menuOpen, setMenuOpen] = useState(false);
    const isArabic = theme.lang === 'ar';

    const links: Array<{ key: PublicPageKey; label: string; href: string }> = [
        { key: 'home', label: theme.nav_home || 'Home', href: route('welcome') },
        { key: 'about', label: theme.nav_about || 'About', href: route('about') },
        {
            key: 'programs',
            label: theme.nav_programs || 'Programs',
            href: route('programs'),
        },
        {
            key: 'contact',
            label: theme.nav_contact || 'Contact',
            href: route('contact'),
        },
    ];

    const switchLanguage = () => {
        const next = isArabic ? 'en' : 'ar';
        document.cookie = `site_lang=${next}; path=/; max-age=31536000; samesite=lax`;
        router.reload();
    };

    const accountLabel = user
        ? isArabic
            ? 'لوحة التحكم'
            : 'Portal'
        : isArabic
          ? 'تسجيل الدخول'
          : 'Log in';

    const accountHref = user ? route('dashboard') : route('login');

    const identity = (
        <Link
            href={route('welcome')}
            className="public-brand-link"
            aria-label={`${theme.school_name} home`}
        >
            {assetUrls.logo_path ? (
                <img
                    src={assetUrls.logo_path}
                    alt=""
                    width="40"
                    height="40"
                    className="h-10 w-10 shrink-0 rounded-full object-cover"
                />
            ) : (
                fallbackLogo(theme.school_name)
            )}
            <span className="min-w-0">
                <span className="block truncate font-semibold text-[var(--public-ivory)]">
                    {theme.school_name}
                </span>
                <span className="hidden text-[10px] uppercase tracking-[0.22em] text-white/65 sm:block">
                    {isArabic ? 'مدرسة المعرفة والمستقبل' : 'Knowledge · Character · Future'}
                </span>
            </span>
        </Link>
    );

    return (
        <header className="public-header">
            <nav
                className="public-nav-frame"
                aria-label="Primary navigation"
            >
                {identity}

                <div className="hidden items-center gap-7 lg:flex">
                    {links.map((link) => (
                        <Link
                            key={link.key}
                            href={link.href}
                            aria-current={link.key === active ? 'page' : undefined}
                            className="public-nav-link"
                        >
                            {link.label}
                        </Link>
                    ))}
                </div>

                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={switchLanguage}
                        className="public-language-button hidden sm:inline-flex"
                        aria-label={isArabic ? 'Switch to English' : 'Switch to Arabic'}
                    >
                        {isArabic ? 'EN' : 'عربي'}
                    </button>

                    <Link href={accountHref} className="public-account-link hidden md:inline-flex">
                        {accountLabel}
                    </Link>

                    <Link href={route('contact')} className="public-primary-button !hidden sm:!inline-flex">
                        {theme.cta_text}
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
                            <path d="M5 12h14" />
                            <path d="m13 6 6 6-6 6" />
                        </svg>
                    </Link>

                    <button
                        type="button"
                        onClick={() => setMenuOpen(true)}
                        aria-expanded={menuOpen}
                        aria-label="Open menu"
                        className="public-menu-button lg:hidden"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            className="h-5 w-5"
                            aria-hidden="true"
                        >
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>
                </div>
            </nav>

            <Dialog open={menuOpen} onClose={setMenuOpen} className="fixed inset-0 z-50 lg:hidden">
                <DialogBackdrop className="fixed inset-0 bg-[#02070c]/80 backdrop-blur-sm transition-opacity duration-200 data-[closed]:opacity-0" />
                <div className="fixed inset-0 overflow-y-auto overscroll-contain p-3 sm:p-5">
                    <DialogPanel className="ms-auto flex min-h-[calc(100svh-1.5rem)] w-full max-w-md flex-col overflow-hidden border border-white/10 bg-[var(--public-midnight)] p-5 shadow-2xl transition duration-300 ease-out data-[closed]:translate-x-6 data-[closed]:opacity-0 rtl:data-[closed]:-translate-x-6 sm:min-h-[calc(100svh-2.5rem)] sm:p-7">
                        <div className="flex items-center justify-between gap-4 border-b border-white/10 pb-5">
                            <DialogTitle className="sr-only">Primary navigation</DialogTitle>
                            {identity}
                            <button
                                type="button"
                                onClick={() => setMenuOpen(false)}
                                autoFocus
                                aria-label="Close menu"
                                className="public-menu-button shrink-0"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                >
                                    <path d="M6 6l12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>

                        <div className="flex flex-1 flex-col justify-center py-10">
                            <p className="public-kicker mb-5">
                                {isArabic ? 'استكشف المدرسة' : 'Explore the school'}
                            </p>
                            <nav aria-label="Mobile navigation" className="space-y-1">
                                {links.map((link, index) => (
                                    <Link
                                        key={link.key}
                                        href={link.href}
                                        onClick={() => setMenuOpen(false)}
                                        aria-current={link.key === active ? 'page' : undefined}
                                        className="public-mobile-nav-link"
                                    >
                                        <span className="text-xs tabular-nums text-white/60" aria-hidden="true">
                                            {String(index + 1).padStart(2, '0')}
                                        </span>
                                        <span>{link.label}</span>
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="1.6"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            className="ms-auto h-5 w-5 rtl:rotate-180"
                                            aria-hidden="true"
                                        >
                                            <path d="M5 12h14" />
                                            <path d="m13 6 6 6-6 6" />
                                        </svg>
                                    </Link>
                                ))}
                            </nav>
                        </div>

                        <div className="grid gap-2 border-t border-white/10 pt-5 sm:grid-cols-2">
                            <button
                                type="button"
                                onClick={switchLanguage}
                                className="public-secondary-button justify-center"
                            >
                                {isArabic ? 'English' : 'العربية'}
                            </button>
                            <Link
                                href={accountHref}
                                onClick={() => setMenuOpen(false)}
                                className="public-secondary-button justify-center"
                            >
                                {accountLabel}
                            </Link>
                            <Link
                                href={route('contact')}
                                onClick={() => setMenuOpen(false)}
                                className="public-primary-button justify-center sm:col-span-2"
                            >
                                {theme.cta_text}
                            </Link>
                        </div>
                    </DialogPanel>
                </div>
            </Dialog>
        </header>
    );
}
