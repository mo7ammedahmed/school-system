import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import FlashMessage from '@/Components/FlashMessage';
import NotificationBell from '@/Components/NotificationBell';
import {
    Icon,
    NavGroup,
    navGroups,
    navItems,
    SidebarLink,
} from '@/Components/Nav';
import { UnreadProvider, useUnread } from '@/Components/UnreadProvider';
import { Dialog, DialogBackdrop, DialogPanel } from '@headlessui/react';
import { Link, usePage } from '@inertiajs/react';
import { NotificationSnapshot, PageProps, PendingCounts } from '@/types';
import { PropsWithChildren, ReactNode, useState } from 'react';

interface VisibleNavItem {
    href: string;
    label: string;
    icon: string;
    group: NavGroup;
    active: boolean;
    badge?: number;
}

/**
 * Nav route name → pending-count key. Screens without a pending state (or a
 * permission) simply never light up.
 */
function pendingKeyFor(href: string): keyof PendingCounts | null {
    switch (href) {
        case 'invoices.index':
            return 'invoices';
        case 'leads.index':
            return 'leads';
        case 'quizzes.index':
            return 'quizzes';
        case 'materials.index':
            return 'materials';
        case 'exams.index':
            return 'exams';
        default:
            return null;
    }
}

function SidebarContent({
    visibleLinks,
    schoolName,
    user,
    unread,
    onNavigate,
}: {
    visibleLinks: VisibleNavItem[];
    schoolName: string;
    user: { name: string; email: string };
    unread: NotificationSnapshot | null;
    onNavigate?: () => void;
}) {
    const groupedLinks = navGroups
        .map((group) => ({
            ...group,
            items: visibleLinks.filter((item) => item.group === group.id),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <>
            <div className="app-sidebar-brand flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
                <Link
                    href="/"
                    onClick={onNavigate}
                    aria-label={`${schoolName} home`}
                    className="rounded-lg"
                >
                    <ApplicationLogo className="h-9 w-auto text-[var(--app-accent)]" />
                </Link>
                <div className="sidebar-brand-text min-w-0">
                    <p className="truncate text-sm font-semibold text-white">
                        {schoolName}
                    </p>
                    <p className="text-[11px] text-white/40">School Management</p>
                </div>
                {onNavigate && (
                    <button
                        type="button"
                        onClick={onNavigate}
                        className="ms-auto rounded-lg p-2 text-white/45 transition hover:bg-white/5 hover:text-white"
                        aria-label="Close navigation"
                    >
                        <svg aria-hidden="true" className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.7} stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                )}
            </div>

            <nav
                className="app-sidebar-links flex-1 space-y-5 overflow-y-auto overscroll-contain px-3 py-4"
                aria-label="Primary navigation"
            >
                <div>
                    <p className="sidebar-group-label px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/30">
                        Overview
                    </p>
                    <div className="mt-1 space-y-0.5">
                        <SidebarLink
                            href={route('dashboard')}
                            active={route().current('dashboard')}
                            icon="dashboard"
                            onClick={onNavigate}
                        >
                            Dashboard
                        </SidebarLink>
                        {/* The bell lives in the top bar on desktop; on mobile the
                            drawer keeps unread alerts inside the primary flow. */}
                        <SidebarLink
                            href={route('notifications.index')}
                            active={route().current('notifications.index')}
                            icon="bell"
                            badge={unread?.unread}
                            onClick={onNavigate}
                            className="lg:hidden"
                        >
                            Notifications
                        </SidebarLink>
                    </div>
                </div>

                {groupedLinks.map((group) => (
                    <div key={group.id}>
                        <p className="sidebar-group-label px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/30">
                            {group.label}
                        </p>
                        <div className="mt-1 space-y-0.5">
                            {group.items.map((item) => (
                                <SidebarLink
                                    key={item.href}
                                    href={item.href}
                                    active={item.active}
                                    icon={item.icon}
                                    badge={item.badge}
                                    onClick={onNavigate}
                                >
                                    {item.label}
                                </SidebarLink>
                            ))}
                        </div>
                    </div>
                ))}
            </nav>

            <div className="shrink-0 border-t border-white/10 p-3">
                <div className="app-sidebar-user flex items-center gap-3 rounded-xl px-2 py-2">
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--app-accent-soft)] text-sm font-semibold text-[var(--app-accent-hover)]">
                        {user.name.charAt(0).toUpperCase()}
                    </div>
                    <div className="sidebar-user-text min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-white">{user.name}</p>
                        <p className="truncate text-[11px] text-white/40">{user.email}</p>
                    </div>
                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="rounded-lg p-1.5 text-white/40 transition hover:bg-white/5 hover:text-white"
                        aria-label="Log out"
                        title="Log out"
                    >
                        <Icon name="export" className="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </>
    );
}

export default function Authenticated(props: PropsWithChildren<{ header?: ReactNode }>) {
    return (
        <UnreadProvider>
            <AuthenticatedShell {...props} />
        </UnreadProvider>
    );
}

function AuthenticatedShell({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const { auth, can, school_name: schoolName } = usePage<PageProps>().props;
    const { snapshot } = useUnread();
    const user = auth.user;

    // The dashboard entrance plays once per session (design system §8.2) —
    // the shell survives Inertia navigations, so a sessionStorage flag keeps
    // the rise/fade from re-triggering on every internal page load.
    const [entrancePlayed] = useState(() => {
        if (typeof window === 'undefined') {
            return true;
        }
        const played = window.sessionStorage.getItem('app-entrance-played') === '1';
        if (!played) {
            window.sessionStorage.setItem('app-entrance-played', '1');
        }
        return played;
    });

    const [sidebarOpen, setSidebarOpen] = useState(false);

    const visibleLinks = navItems
        .filter((item) => can[item.permission])
        .map((item) => {
            // Live unread messages on the Messages item; pending-item counts on
            // the management screens (invoices, leads, quizzes, materials, exams).
            const pendingKey = item.href === 'messages.index' ? null : pendingKeyFor(item.href);
            const badge =
                item.href === 'messages.index'
                    ? snapshot?.messages
                    : pendingKey
                      ? snapshot?.pending?.[pendingKey]
                      : undefined;

            return {
                href: route(item.href) as unknown as string,
                label: item.label,
                icon: item.icon,
                group: item.group,
                active: route().current(item.href),
                badge,
            };
        });

    return (
        <div className="app-shell min-h-screen">
            <a
                href="#main-content"
                onClick={() => {
                    requestAnimationFrame(() => {
                        document.getElementById('main-content')?.focus();
                    });
                }}
                className="fixed start-4 top-3 z-[100] -translate-y-20 rounded-full bg-[var(--app-accent)] px-4 py-2 text-sm font-semibold text-black transition-transform focus-visible:translate-y-0"
            >
                Skip to main content
            </a>

            {/* Desktop sidebar — 240u wide; icon-only rail on tablet */}
            <aside
                className="app-sidebar fixed inset-y-0 start-0 z-40 hidden flex-col border-e border-white/10 bg-black/60 backdrop-blur-2xl md:flex"
                aria-label="Workspace navigation"
            >
                <SidebarContent
                    visibleLinks={visibleLinks}
                    schoolName={schoolName ?? 'School'}
                    user={{ name: user.name, email: user.email }}
                    unread={snapshot}
                />
            </aside>

            {/* Mobile drawer — Headless UI owns focus trapping, Escape, scroll
                locking, and focus restoration to the menu button. */}
            <Dialog
                open={sidebarOpen}
                onClose={() => setSidebarOpen(false)}
                className="relative z-50 md:hidden"
            >
                <DialogBackdrop
                    transition
                    className="fixed inset-0 bg-black/70 backdrop-blur-sm transition-opacity duration-200 data-[closed]:opacity-0"
                />
                <div className="fixed inset-0 flex overflow-hidden">
                    <DialogPanel
                        transition
                        id="mobile-navigation"
                        aria-label="Workspace navigation"
                        className="flex h-full w-72 max-w-[85vw] flex-col overscroll-contain border-e border-white/10 bg-black/90 backdrop-blur-2xl transition-transform duration-200 data-[closed]:-translate-x-full"
                    >
                        <SidebarContent
                            visibleLinks={visibleLinks}
                            schoolName={schoolName ?? 'School'}
                            user={{ name: user.name, email: user.email }}
                            unread={snapshot}
                            onNavigate={() => setSidebarOpen(false)}
                        />
                    </DialogPanel>
                </div>
            </Dialog>

            {/* Top bar — 64u tall */}
            <header className="app-topbar sticky top-0 z-30 flex items-center gap-3 border-b border-white/10 bg-black/40 px-4 backdrop-blur-xl md:ps-[var(--sidebar-width)] lg:pe-8">
                <button
                    type="button"
                    onClick={() => setSidebarOpen((open) => !open)}
                    aria-expanded={sidebarOpen}
                    aria-controls="mobile-navigation"
                    className="rounded-lg p-2 text-white/70 transition hover:bg-white/5 hover:text-white md:hidden"
                    aria-label={sidebarOpen ? 'Close navigation' : 'Open navigation'}
                >
                    <svg aria-hidden="true" className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth={1.6} stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div className="hidden items-center gap-2 sm:flex">
                    <span aria-hidden="true" className="h-2 w-2 rounded-full bg-[var(--app-accent)]" />
                    <span className="text-sm text-white/50">{schoolName ?? 'School'}</span>
                </div>

                <div className="ms-auto flex items-center gap-2">
                    <NotificationBell />
                    <Dropdown>
                        <Dropdown.Trigger
                            ariaLabel="Open user menu"
                            className="flex items-center gap-2 rounded-full border border-white/10 bg-white/5 py-1.5 ps-1.5 pe-3 text-sm font-medium text-white/80 transition hover:bg-white/10"
                        >
                            <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[var(--app-accent)] text-xs font-bold text-black">
                                {user.name.charAt(0).toUpperCase()}
                            </span>
                            <span className="hidden sm:block">{user.name}</span>
                            <svg aria-hidden="true" className="h-4 w-4 text-white/40" fill="none" viewBox="0 0 24 24" strokeWidth={1.6} stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </Dropdown.Trigger>

                        <Dropdown.Content>
                            <Dropdown.Link href={route('profile.edit')}>Profile</Dropdown.Link>
                            {can['releases.view'] && (
                                <Dropdown.Link href={route('releases.index')}>Releases</Dropdown.Link>
                            )}
                            <Dropdown.Link href={route('logout')} method="post" as="button">
                                Log Out
                            </Dropdown.Link>
                        </Dropdown.Content>
                    </Dropdown>
                </div>
            </header>

            <main
                id="main-content"
                tabIndex={-1}
                className="min-w-0 overflow-x-clip px-4 pb-16 pt-6 sm:px-8 md:ps-[var(--sidebar-width)] lg:pe-10"
            >
                <div className={entrancePlayed ? '' : 'entrance-rise'}>
                    {header && <div className="mb-6">{header}</div>}
                    {children}
                </div>
            </main>

            <FlashMessage />
        </div>
    );
}
