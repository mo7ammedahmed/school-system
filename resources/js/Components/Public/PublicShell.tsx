import { CSSProperties, PropsWithChildren } from 'react';
import { ThemeSettings } from '@/types';

/**
 * The dark public-page shell shared by every public page. The active language
 * (resolved server-side: visitor's nav choice → school default → content
 * auto-detection) drives dir="rtl"/lang="ar" and the Arabic typography class,
 * mirroring the hero, nav and arrows. English stays LTR.
 */
export default function PublicShell({
    theme,
    children,
}: PropsWithChildren<{ theme: ThemeSettings }>) {
    const isArabic = theme.lang === 'ar';
    const publicStyle = {
        '--public-brand': theme.primary_color,
        '--public-secondary': theme.secondary_color,
        '--public-accent': theme.accent_color,
    } as CSSProperties;

    return (
        <div
            dir={isArabic ? 'rtl' : 'ltr'}
            lang={isArabic ? 'ar' : 'en'}
            style={publicStyle}
            className={`public-site relative min-h-screen overflow-x-clip ${isArabic ? 'rtl-site' : ''}`}
        >
            <a
                href="#public-main"
                className="public-skip-link"
                onClick={() => {
                    requestAnimationFrame(() => {
                        document.getElementById('public-main')?.focus();
                    });
                }}
            >
                {isArabic ? 'تجاوز إلى المحتوى' : 'Skip to content'}
            </a>
            {children}
        </div>
    );
}
