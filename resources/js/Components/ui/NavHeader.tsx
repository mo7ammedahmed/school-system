import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';
import BrandMark from '@/Components/ui/BrandMark';
import { ThemeSettings, WelcomeAssets } from '@/types';

export interface NavLinkItem {
    key: string;
    label: string;
    href: string;
}

/**
 * NavHeader — the floating pill navbar of the cinematic public design system
 * (design-system §8.1): a rounded-full, blurred pill carrying the school
 * identity, center links, and the functional actions (locale, login, CTA,
 * menu). RTL is handled at the primitive level with logical properties and
 * the `rtl:` variant of the chevron.
 */
export default function NavHeader({
    theme,
    assetUrls,
    active,
    links,
    identity,
    localeButton,
    account,
    cta,
    menuButton,
}: {
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    active: string;
    links: NavLinkItem[];
    identity?: ReactNode;
    localeButton?: ReactNode;
    account?: ReactNode;
    cta?: ReactNode;
    menuButton?: ReactNode;
}) {
    const defaultIdentity = (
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
                <span className="public-logo-mark" aria-hidden="true">
                    <BrandMark className="h-6 w-6" />
                </span>
            )}
            <span className="min-w-0">
                <span className="block truncate font-semibold text-[var(--public-ivory)]">
                    {theme.school_name}
                </span>
                <span className="hidden text-[10px] uppercase tracking-[0.22em] text-white/65 sm:block">
                    {theme.lang === 'ar'
                        ? 'مدرسة المعرفة والمستقبل'
                        : 'Knowledge · Character · Future'}
                </span>
            </span>
        </Link>
    );

    return (
        <header className="public-header">
            <nav className="public-nav-frame" aria-label="Primary navigation">
                {identity ?? defaultIdentity}

                <div className="hidden items-center gap-6 lg:flex">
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
                    {localeButton}
                    {account}
                    {cta}
                    {menuButton}
                </div>
            </nav>
        </header>
    );
}
