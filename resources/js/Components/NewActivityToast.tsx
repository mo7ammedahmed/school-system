import { router } from '@inertiajs/react';
import { NotificationSnapshot } from '@/types';
import { useUnread } from '@/Components/UnreadProvider';
import { playChime, soundEnabled } from '@/lib/sound';
import { useEffect, useRef, useState } from 'react';

const TOAST_MS = 6000;

interface ToastState {
    title: string;
    body?: string;
    url?: string | null;
    kind: 'message' | 'notification';
}

/**
 * Watches the shared 6s unread poll and pops a subtle toast the moment a new
 * message or notification arrives while the user is elsewhere in the app.
 * Suppressed on the screen the activity belongs to (the user is already
 * looking at it), and the optional chime only plays when a toast actually
 * shows.
 */
export default function NewActivityToast() {
    const { snapshot } = useUnread();
    const previousRef = useRef<NotificationSnapshot | null>(null);
    const [toast, setToast] = useState<ToastState | null>(null);
    const timerRef = useRef<number | null>(null);

    useEffect(() => {
        const current = snapshot;
        const previous = previousRef.current;
        previousRef.current = current;

        if (!current || !previous) return;

        const newMessages = current.messages - previous.messages;
        const newNotifications = current.notifications - previous.notifications;

        if (newMessages <= 0 && newNotifications <= 0) return;

        // On the screen the activity belongs to? Then it is already visible —
        // no toast needed (and the other kind still gets one if it arrived).
        const onMessagesPage = !!route().current('messages.index');
        const onNotificationsPage = !!route().current('notifications.index');

        let next: ToastState | null = null;

        if (newMessages > 0 && !onMessagesPage) {
            const latest = current.latest_message;
            if (latest) {
                // Deep-link into the exact thread — the hub opens ?with=<dm>
                // or ?channel=<channel> directly.
                const threadUrl = latest.channel_id
                    ? route('messages.index', { channel: latest.channel_id })
                    : latest.conversation_id
                      ? route('messages.index', { with: latest.conversation_id })
                      : route('messages.index');

                next = {
                    title: latest.channel_name
                        ? `${latest.sender_name} messaged in #${latest.channel_name}`
                        : `${latest.sender_name} messaged you`,
                    body: latest.body || undefined,
                    url: threadUrl,
                    kind: 'message',
                };
            } else {
                next = {
                    title: `${newMessages} new message${newMessages === 1 ? '' : 's'}`,
                    url: route('messages.index'),
                    kind: 'message',
                };
            }
        } else if (newNotifications > 0 && !onNotificationsPage) {
            const newest = current.recent.find((item) => !item.read) ?? current.recent[0];
            if (newest) {
                next = {
                    title: newest.title,
                    body: newest.body || undefined,
                    url: newest.url ?? route('notifications.index'),
                    kind: 'notification',
                };
            } else {
                next = {
                    title: `${newNotifications} new notification${newNotifications === 1 ? '' : 's'}`,
                    url: route('notifications.index'),
                    kind: 'notification',
                };
            }
        }

        if (!next) return;

        if (soundEnabled()) {
            playChime();
        }

        setToast(next);
        if (timerRef.current !== null) {
            window.clearTimeout(timerRef.current);
        }
        timerRef.current = window.setTimeout(() => setToast(null), TOAST_MS);
    }, [snapshot]);

    useEffect(
        () => () => {
            if (timerRef.current !== null) {
                window.clearTimeout(timerRef.current);
            }
        },
        [],
    );

    const open = () => {
        if (toast?.url) {
            router.visit(toast.url);
        }
        setToast(null);
    };

    if (!toast) return null;

    return (
        <>
            <style>{`
                @keyframes toast-in {
                    from { opacity: 0; transform: translateY(12px) scale(0.98); }
                    to { opacity: 1; transform: translateY(0) scale(1); }
                }
            `}</style>
            <button
                type="button"
                onClick={open}
                aria-label={toast.title}
                className="liquid-glass fixed bottom-5 end-5 z-[70] flex max-w-[calc(100vw-2.5rem)] items-start gap-3 rounded-2xl border border-white/10 px-4 py-3 text-start shadow-2xl"
                style={{ animation: 'toast-in 0.25s ease-out' }}
            >
                <span
                    className={`mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm ${
                        toast.kind === 'message'
                            ? 'bg-sky-400/15 text-sky-300'
                            : 'bg-[var(--app-accent-soft)] text-[var(--app-accent-hover)]'
                    }`}
                >
                    {toast.kind === 'message' ? '💬' : '🔔'}
                </span>
                <span className="min-w-0">
                    <span className="block truncate text-sm font-semibold text-white">{toast.title}</span>
                    {toast.body && (
                        <span className="mt-0.5 line-clamp-2 block text-xs text-white/55">{toast.body}</span>
                    )}
                    <span className="mt-1 block text-[11px] font-medium text-[var(--app-accent)]">
                        {toast.kind === 'message' ? 'Open Messages →' : 'Open →'}
                    </span>
                </span>
            </button>
        </>
    );
}
