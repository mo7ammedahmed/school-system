/**
 * LocaleSwitcher — the EN/عربي toggle of the design system. Persists the
 * choice in the same `site_lang` cookie the server-side language resolver
 * reads, then reloads (or lets the caller run an Inertia reload via
 * `onSwitch`). Mirrors under RTL via CSS logical properties.
 */
export default function LocaleSwitcher({
    isArabic,
    className = '',
    onSwitch,
}: {
    isArabic: boolean;
    className?: string;
    onSwitch?: () => void;
}) {
    const switchLanguage = () => {
        const next = isArabic ? 'en' : 'ar';
        document.cookie = `site_lang=${next}; path=/; max-age=31536000; samesite=lax`;
        if (onSwitch) {
            onSwitch();
        } else {
            window.location.reload();
        }
    };

    return (
        <button
            type="button"
            onClick={switchLanguage}
            className={className}
            aria-label={isArabic ? 'Switch to English' : 'Switch to Arabic'}
        >
            {isArabic ? 'EN' : 'عربي'}
        </button>
    );
}
