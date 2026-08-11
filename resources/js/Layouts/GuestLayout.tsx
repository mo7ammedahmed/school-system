import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren } from 'react';
import { PageProps, PublicSchool } from '@/types';

export default function Guest({ children }: PropsWithChildren) {
    const { props } = usePage<PageProps<{ public_school?: PublicSchool | null }>>();
    const school = props.public_school;

    const initial = (school?.name ?? 'S').trim().charAt(0).toUpperCase() || 'S';

    return (
        <div className="app-shell flex min-h-screen flex-col items-center px-4 py-10 sm:justify-center sm:py-0">
            {/* School brand */}
            <div className="flex flex-col items-center text-center">
                {school?.logo_url ? (
                    <img
                        src={school.logo_url}
                        alt={`${school.name} logo`}
                        className="h-16 w-16 rounded-full object-cover shadow-lg"
                    />
                ) : (
                    <span
                        className="flex h-16 w-16 items-center justify-center rounded-full text-2xl font-bold text-black shadow-lg"
                        style={{ backgroundColor: school?.primary_color ?? '#3b82f6' }}
                        aria-hidden="true"
                    >
                        {initial}
                    </span>
                )}
                <h1 className="mt-4 text-2xl font-semibold tracking-tight">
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
                className="mt-6 inline-flex items-center gap-2 text-sm text-[var(--app-fg-muted)] transition hover:text-[var(--app-fg)]"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="h-4 w-4"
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
