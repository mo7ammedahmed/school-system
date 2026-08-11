import { Link } from '@inertiajs/react';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginationProps {
    links: PaginationLink[];
}

export default function Pagination({ links }: PaginationProps) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav
            className="flex items-center justify-between"
            aria-label="Table pagination"
        >
            <div className="flex flex-1 justify-between sm:hidden">
                {links.map((link, index) => {
                    if (index === 0) {
                        return link.url ? (
                            <Link
                                key={index}
                                href={link.url}
                                className="rounded-full border border-white/10 px-4 py-2 text-sm text-white/70 transition hover:bg-white/5 hover:text-white"
                                preserveScroll
                            >
                                Previous
                            </Link>
                        ) : (
                            <span
                                key={index}
                                aria-disabled="true"
                                className="cursor-not-allowed rounded-full border border-white/5 px-4 py-2 text-sm text-white/25"
                            >
                                Previous
                            </span>
                        );
                    }
                    if (index === links.length - 1) {
                        return link.url ? (
                            <Link
                                key={index}
                                href={link.url}
                                className="rounded-full border border-white/10 px-4 py-2 text-sm text-white/70 transition hover:bg-white/5 hover:text-white"
                                preserveScroll
                            >
                                Next
                            </Link>
                        ) : (
                            <span
                                key={index}
                                aria-disabled="true"
                                className="cursor-not-allowed rounded-full border border-white/5 px-4 py-2 text-sm text-white/25"
                            >
                                Next
                            </span>
                        );
                    }
                    return null;
                })}
            </div>

            <div className="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                <div>
                    <p className="text-sm text-white/45">
                        Showing page{' '}
                        <span className="font-semibold text-white/80">
                            {
                                links.find((link) => link.active)?.label ??
                                    '1'
                            }
                        </span>{' '}
                        of{' '}
                        <span className="font-semibold text-white/80">
                            {links.length - 2}
                        </span>
                    </p>
                </div>
                <div>
                    <div className="isolate inline-flex gap-1" aria-label="Pages">
                        {links.map((link, index) => {
                            if (link.url === null) {
                                return (
                                    <span
                                        key={index}
                                        aria-disabled="true"
                                        className="relative inline-flex cursor-default items-center rounded-lg px-3 py-2 text-sm font-semibold text-white/25"
                                    >
                                        <span
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    </span>
                                );
                            }

                            return (
                                <Link
                                    key={index}
                                    href={link.url}
                                    preserveScroll
                                    aria-current={link.active ? 'page' : undefined}
                                    className={`relative inline-flex items-center rounded-lg px-3 py-2 text-sm font-semibold transition ${
                                        link.active
                                            ? 'z-10 bg-[var(--app-accent)] text-black'
                                            : 'text-white/65 ring-1 ring-inset ring-white/10 hover:bg-white/5 hover:text-white'
                                    }`}
                                >
                                    <span
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                </Link>
                            );
                        })}
                    </div>
                </div>
            </div>
        </nav>
    );
}
