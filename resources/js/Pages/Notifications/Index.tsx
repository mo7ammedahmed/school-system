import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { AppNotification, NotificationType } from '@/types';
import { api } from '@/lib/api';
import { useState } from 'react';

interface NotificationsProps {
    notifications: {
        data: AppNotification[];
        links: { url: string | null; label: string; active: boolean }[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    unread_count: number;
}

const typeMeta: Record<NotificationType, { icon: string; chip: string }> = {
    message: { icon: '💬', chip: 'bg-sky-400/10 text-sky-300' },
    broadcast: { icon: '📣', chip: 'bg-amber-400/10 text-amber-300' },
    alert: { icon: '🔔', chip: 'bg-[var(--app-accent-soft)] text-[var(--app-accent-hover)]' },
};

function fmtFull(iso?: string | null): string {
    if (!iso) return '';
    return new Date(iso).toLocaleString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

export default function Notifications({ notifications, unread_count }: NotificationsProps) {
    const [busyId, setBusyId] = useState<string | null>(null);

    const open = async (notification: AppNotification) => {
        setBusyId(notification.id);
        try {
            await api<{ ok: boolean }>(route('notifications.read', notification.id), {
                method: 'POST',
            });
        } catch {
            // Best-effort; navigation still happens.
        }
        if (notification.url) {
            router.visit(notification.url);
        } else {
            router.reload({ only: ['notifications'] });
        }
    };

    const markAllRead = () => {
        router.post(
            route('notifications.read-all'),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="text-2xl font-semibold text-white">Notifications</h2>
                    {unread_count > 0 && (
                        <button
                            type="button"
                            onClick={markAllRead}
                            className="ms-auto rounded-full border border-white/10 bg-white/5 px-4 py-1.5 text-xs font-medium text-white/70 transition hover:bg-white/10 hover:text-white"
                        >
                            Mark all read
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Notifications" />

            <div className="mx-auto max-w-3xl">
                <div className="liquid-glass overflow-hidden rounded-[1.25rem]">
                    {notifications.data.length === 0 ? (
                        <div className="px-6 py-20 text-center">
                            <p className="text-3xl">🔕</p>
                            <p className="mt-3 text-sm font-medium text-white/60">
                                No notifications yet
                            </p>
                            <p className="mt-1 text-xs text-white/35">
                                Payment receipts, new leads, enrollments and staff messages will
                                land here.
                            </p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-white/6">
                            {notifications.data.map((notification) => {
                                const meta = typeMeta[notification.type] ?? typeMeta.alert;
                                return (
                                    <li key={notification.id}>
                                        <button
                                            type="button"
                                            disabled={busyId === notification.id}
                                            onClick={() => open(notification)}
                                            className={`flex w-full items-start gap-4 px-5 py-4 text-start transition hover:bg-white/[0.04] ${
                                                notification.read ? 'opacity-70' : 'bg-white/[0.03]'
                                            }`}
                                        >
                                            <span className="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/5 text-lg">
                                                {meta.icon}
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="flex items-center justify-between gap-3">
                                                    <span
                                                        className={`truncate text-sm ${
                                                            notification.read
                                                                ? 'text-white/60'
                                                                : 'font-semibold text-white'
                                                        }`}
                                                    >
                                                        {notification.title}
                                                    </span>
                                                    <span
                                                        className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium capitalize ${meta.chip}`}
                                                    >
                                                        {notification.type}
                                                    </span>
                                                </span>
                                                {notification.body && (
                                                    <span className="mt-1 block whitespace-pre-wrap text-sm text-white/45">
                                                        {notification.body}
                                                    </span>
                                                )}
                                                <span className="mt-1.5 block text-[11px] text-white/30">
                                                    {fmtFull(notification.created_at)}
                                                </span>
                                            </span>
                                            {!notification.read && (
                                                <span className="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[var(--app-accent)]" />
                                            )}
                                        </button>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>

                {notifications.last_page > 1 && (
                    <nav className="mt-5 flex items-center justify-between text-sm">
                        <span className="text-white/40">
                            Page {notifications.current_page} of {notifications.last_page}
                        </span>
                        <span className="flex gap-2">
                            {notifications.links
                                .filter((link) => link.url)
                                .map((link, index) => (
                                    <Link
                                        key={`${link.label}-${index}`}
                                        href={link.url!}
                                        preserveScroll
                                        className={`rounded-lg border px-3 py-1.5 text-xs font-medium transition ${
                                            link.active
                                                ? 'border-[var(--app-accent)] bg-[var(--app-accent)] text-black'
                                                : 'border-white/10 bg-white/5 text-white/60 hover:bg-white/10 hover:text-white'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                        </span>
                    </nav>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
