import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren } from 'react';
import { PageProps, PublicSchool } from '@/types';
import BrandMark from '@/Components/ui/BrandMark';

/**
 * GuestLayout — the auth shell (design-system §7.2): centered card on the
 * warm-black cinematic stage with the BrandMark lantern + wordmark at the
 * top. No video plate, no sidebar — just the brand, the glass card, and a
 * way back to the public site.
 */
export default function Guest({ children }: PropsWithChildren) {
    const { props } = usePage<PageProps<{ public_school?: PublicSchool | null }>>();
    const school = props.public_school;

    return (
        <div className="app-shell auth-view flex min-h-screen flex-col items-center px-4 py-10 sm:justify-center sm:py-0">
            {/* Brand: the Noor lantern + wordmark */}
            <div className="flex flex-col items-center text-center">
                {school?.logo_url ? (
                    <img
                        src={school.logo_url}
                        alt={`${school.name} logo`}
                        className="h-14 w-14 rounded-full object-cover shadow-lg ring-1 ring-[var(--app-accent)]/45"
                    />
                ) : (
                    <BrandMark
                        className="h-14 w-14 drop-shadow-[0_6px_18px_rgba(217,180,99,0.35)]"
                        label={`${school?.name ?? 'Al Noor School'} mark`}
                    />
                )}
                <h1 className="mt-4 font-[var(--app-font-heading)] text-2xl font-extrabold tracking-[-0.02em] text-[var(--app-fg)]">
                    {school?.name ?? 'Welcome back'}
                </h1>
                {school?.tagline && (
                    <p className="mt-1 text-sm text-[var(--app-fg-muted)]">
                        {school.tagline}
                    </p>
                )}
            </div>

            <div className="liquid-glass-strong mt-8 w-full px-6 py-8 sm:max-w-md sm:rounded-[1.5rem]">
                {children}
            </div>

            <Link
                href="/"
                className="mt-6 inline-flex items-center gap-2 text-sm text-[var(--app-fg-muted)] transition hover:text-[var(--app-accent)]"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="h-4 w-4 rtl:rotate-180"
                    aria-hidden="true"
                >
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                Back to the school website
            </Link>
        </div>
    );
}
