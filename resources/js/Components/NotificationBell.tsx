import { router } from '@inertiajs/react';
import { AppNotification } from '@/types';
import { api } from '@/lib/api';
import { primeAudio, setSoundEnabled, soundEnabled } from '@/lib/sound';
import { useState } from 'react';
import { useUnread } from '@/Components/UnreadProvider';

function fmtTime(iso?: string | null): string {
    if (!iso) return '';
    const date = new Date(iso);
    const diff = Date.now() - date.getTime();
    const minutes = Math.floor(diff / 60000);
    if (minutes < 1) return 'now';
    if (minutes < 60) return `${minutes}m ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;
    const days = Math.floor(hours / 24);
    if (days < 7) return `${days}d ago`;
    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
}

const typeDot: Record<string, string> = {
    message: 'bg-sky-400',
    broadcast: 'bg-amber-400',
    alert: 'bg-[var(--app-accent)]',
};

function BellIcon({ className }: { className?: string }) {
    return (
        <svg className={className} fill="none" viewBox="0 0 24 24" strokeWidth={1.6} stroke="currentColor" aria-hidden="true">
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"
            />
        </svg>
    );
}

export default function NotificationBell() {
    const { snapshot, setSnapshot } = useUnread();
    const [open, setOpen] = useState(false);
    const [soundOn, setSoundOn] = useState(soundEnabled());

    const total = snapshot?.unread ?? 0;

    const openNotification = async (notification: AppNotification) => {
        setOpen(false);
        try {
            await api<{ ok: boolean }>(route('notifications.read', notification.id), {
                method: 'POST',
            });
        } catch {
            // Read-marking is best-effort; navigation still proceeds.
        }
        if (notification.url) {
            router.visit(notification.url);
        } else {
            setSnapshot((current) =>
                current
                    ? {
                          ...current,
                          unread: Math.max(0, current.unread - 1),
                          notifications: Math.max(0, current.notifications - 1),
                          recent: current.recent.map((item) =>
                              item.id === notification.id ? { ...item, read: true } : item,
                          ),
                      }
                    : current,
            );
        }
    };

    const markAllRead = () => {
        router.post(
            route('notifications.read-all'),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSnapshot((current) =>
                        current ? { ...current, unread: 0, notifications: 0 } : current,
                    );
                },
            },
        );
    };

    return (
        <div className="relative">
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                aria-label={`Notifications${total > 0 ? ` (${total} unread)` : ''}`}
                className="relative rounded-full border border-white/10 bg-white/5 p-2 text-white/70 transition hover:bg-white/10 hover:text-white"
            >
                <BellIcon className="h-5 w-5" />
                {total > 0 && (
                    <span className="absolute -end-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-[var(--app-danger-strong)] px-1 text-[10px] font-bold text-white ring-2 ring-[#0b0b0d]">
                        {total > 99 ? '99+' : total}
                    </span>
                )}
            </button>

            {open && (
                <div
                    className="fixed inset-0 z-40"
                    onClick={() => setOpen(false)}
                    aria-hidden="true"
                />
            )}

            {open && (
                <div className="absolute end-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] origin-top-right overflow-hidden rounded-xl border border-white/10 bg-[#101013] shadow-2xl backdrop-blur-2xl ltr:origin-top-right rtl:origin-top-left">
                    <div className="flex items-center justify-between border-b border-white/10 px-4 py-3">
                        <p className="text-sm font-semibold text-white">Notifications</p>
                        <div className="flex items-center gap-3">
                            {snapshot && snapshot.messages > 0 && (
                                <span className="rounded-full bg-sky-400/10 px-2 py-0.5 text-[11px] font-medium text-sky-300">
                                    {snapshot.messages} message{snapshot.messages === 1 ? '' : 's'}
                                </span>
                            )}
                            <button
                                type="button"
                                onClick={markAllRead}
                                className="text-xs font-medium text-[var(--app-accent)] transition hover:text-[var(--app-accent-hover)]"
                            >
                                Mark all read
                            </button>
                        </div>
                    </div>

                    <div className="max-h-96 overflow-y-auto">
                        {!snapshot || snapshot.recent.length === 0 ? (
                            <p className="px-4 py-10 text-center text-sm text-white/40">
                                You are all caught up.
                            </p>
                        ) : (
                            snapshot.recent.map((notification) => (
                                <button
                                    key={notification.id}
                                    type="button"
                                    onClick={() => openNotification(notification)}
                                    className={`flex w-full items-start gap-3 px-4 py-3 text-start transition hover:bg-white/5 ${
                                        !notification.read ? 'bg-white/[0.03]' : ''
                                    }`}
                                >
                                    <span
                                        className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${
                                            notification.read ? 'bg-white/15' : typeDot[notification.type]
                                        }`}
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span
                                            className={`block truncate text-sm ${
                                                notification.read ? 'text-white/60' : 'font-semibold text-white'
                                            }`}
                                        >
                                            {notification.title}
                                        </span>
                                        {notification.body && (
                                            <span className="mt-0.5 line-clamp-2 block text-xs text-white/45">
                                                {notification.body}
                                            </span>
                                        )}
                                        <span className="mt-1 block text-[11px] text-white/30">
                                            {fmtTime(notification.created_at)}
                                        </span>
                                    </span>
                                </button>
                            ))
                        )}
                    </div>

                    <div className="flex items-center justify-between border-t border-white/10 px-4 py-2.5">
                        <span className="text-xs font-medium text-white/60">
                            Sound on new message
                        </span>
                        <button
                            type="button"
                            role="switch"
                            aria-checked={soundOn}
                            aria-label="Toggle notification sound"
                            onClick={() => {
                                const next = !soundOn;
                                setSoundOn(next);
                                setSoundEnabled(next);
                                // The click is a user gesture — unlock audio so
                                // the next arrival's chime actually plays.
                                primeAudio();
                            }}
                            className={`relative h-5 w-9 rounded-full transition ${
                                soundOn ? 'bg-[var(--app-accent)]' : 'bg-white/15'
                            }`}
                        >
                            <span
                                className={`absolute start-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform ${
                                    soundOn ? 'translate-x-4 rtl:-translate-x-4' : ''
                                }`}
                            />
                        </button>
                    </div>
                    <div className="border-t border-white/10 px-4 py-2.5">
                        <button
                            type="button"
                            onClick={() => {
                                setOpen(false);
                                router.visit(route('notifications.index'));
                            }}
                            className="w-full rounded-lg py-1.5 text-center text-xs font-medium text-white/60 transition hover:bg-white/5 hover:text-white"
                        >
                            View all notifications
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
