import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import { Head, router, usePage } from '@inertiajs/react';
import {
    ActiveChannel,
    ActiveConversation,
    ChannelThread,
    ConversationThread,
    MessageItem,
    PageProps,
    StaffMember,
} from '@/types';
import { api } from '@/lib/api';
import { FormEvent, KeyboardEvent, useEffect, useRef, useState } from 'react';

const THREAD_POLL_MS = 7000;
const MESSAGE_POLL_MS = 3000;

interface MessagesProps {
    threads: ConversationThread[];
    channels: ChannelThread[];
    active: ActiveConversation | null;
    active_channel: ActiveChannel | null;
    staff: StaffMember[];
    can_broadcast: boolean;
}

type ActiveThread =
    | {
          kind: 'dm';
          id: number;
          other: { id: number; name: string; role: string | null };
      }
    | {
          kind: 'channel';
          id: number;
          name: string;
          description: string | null;
          member_count: number;
      };

function fmtClock(iso?: string | null): string {
    if (!iso) return '';
    const date = new Date(iso);
    const now = new Date();
    const sameDay =
        date.getFullYear() === now.getFullYear() &&
        date.getMonth() === now.getMonth() &&
        date.getDate() === now.getDate();
    const time = date.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
    if (sameDay) return time;
    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) + ', ' + time;
}

function fmtRelative(iso?: string | null): string {
    if (!iso) return '';
    const diff = Date.now() - new Date(iso).getTime();
    const minutes = Math.floor(diff / 60000);
    if (minutes < 1) return 'now';
    if (minutes < 60) return `${minutes}m`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h`;
    const days = Math.floor(hours / 24);
    if (days < 7) return `${days}d`;
    return new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
}

function receiptLabel(message: MessageItem, isChannel: boolean): string {
    if (isChannel) {
        if (message.read_count == null || message.read_count === 0) return '· Sent';
        const others = Math.max(0, (message.member_count ?? 1) - 1);
        return `· Read by ${message.read_count} of ${others}`;
    }
    return message.read_at ? '· Read' : '· Sent';
}

const roleChip: Record<string, string> = {
    admin: 'bg-[var(--app-accent-soft)] text-[var(--app-accent-hover)]',
    teacher: 'bg-sky-400/10 text-sky-300',
    accountant: 'bg-emerald-400/10 text-emerald-300',
};

function avatarColor(id: number): string {
    const palette = [
        'bg-rose-400/20 text-rose-300',
        'bg-sky-400/20 text-sky-300',
        'bg-emerald-400/20 text-emerald-300',
        'bg-amber-400/20 text-amber-300',
        'bg-violet-400/20 text-violet-300',
    ];
    return palette[id % palette.length];
}

export default function Messages({
    threads: initialThreads,
    channels: initialChannels,
    active: initialActive,
    active_channel: initialChannel,
    staff,
    can_broadcast,
}: MessagesProps) {
    const [threads, setThreads] = useState(initialThreads);
    const [channels, setChannels] = useState(initialChannels);
    const [active, setActive] = useState<ActiveThread | null>(() => {
        if (initialActive) {
            return { kind: 'dm', id: initialActive.id, other: initialActive.other };
        }
        if (initialChannel) {
            return {
                kind: 'channel',
                id: initialChannel.id,
                name: initialChannel.name,
                description: initialChannel.description,
                member_count: initialChannel.member_count,
            };
        }
        return null;
    });
    const [messages, setMessages] = useState<MessageItem[]>(() =>
        initialActive?.messages ?? initialChannel?.messages ?? [],
    );
    const [draft, setDraft] = useState('');
    const [sending, setSending] = useState(false);
    const [showList, setShowList] = useState(!initialActive && !initialChannel);
    const [newChatOpen, setNewChatOpen] = useState(false);
    const [broadcastOpen, setBroadcastOpen] = useState(false);
    const [broadcastTitle, setBroadcastTitle] = useState('');
    const [broadcastBody, setBroadcastBody] = useState('');
    const [broadcastSending, setBroadcastSending] = useState(false);
    const [newRecipient, setNewRecipient] = useState('');
    const [newBody, setNewBody] = useState('');
    const [newSending, setNewSending] = useState(false);

    const lastIdRef = useRef(initialActive?.messages.at(-1)?.id ?? initialChannel?.messages.at(-1)?.id ?? 0);
    const scrollRef = useRef<HTMLDivElement>(null);
    // Always-current thread for guarding against stale in-flight poll responses.
    const activeRef = useRef(active);
    activeRef.current = active;

    // Sync when the server hands us a freshly opened conversation (router.get).
    useEffect(() => {
        if (!initialActive) return;
        setActive({ kind: 'dm', id: initialActive.id, other: initialActive.other });
        setMessages(initialActive.messages);
        lastIdRef.current = initialActive.messages.at(-1)?.id ?? 0;
        setShowList(false);
    }, [initialActive]);

    useEffect(() => {
        if (!initialChannel) return;
        setActive({
            kind: 'channel',
            id: initialChannel.id,
            name: initialChannel.name,
            description: initialChannel.description,
            member_count: initialChannel.member_count,
        });
        setMessages(initialChannel.messages);
        lastIdRef.current = initialChannel.messages.at(-1)?.id ?? 0;
        setShowList(false);
    }, [initialChannel]);

    useEffect(() => {
        setThreads(initialThreads);
    }, [initialThreads]);

    useEffect(() => {
        setChannels(initialChannels);
    }, [initialChannels]);

    const scrollToBottom = () => {
        requestAnimationFrame(() => {
            scrollRef.current?.scrollTo({ top: scrollRef.current.scrollHeight });
        });
    };

    useEffect(() => {
        scrollToBottom();
    }, [messages.length, active]);

    // Real-time: fetch newer messages while a thread (DM or channel) is open.
    useEffect(() => {
        if (!active) return;
        const threadId = active.id;
        const threadKind = active.kind;

        const timer = setInterval(async () => {
            try {
                const url =
                    threadKind === 'dm'
                        ? `${route('messages.show', threadId)}?after_id=${lastIdRef.current}`
                        : `${route('messages.channel-show', threadId)}?after_id=${lastIdRef.current}`;
                const data = await api<{ messages: MessageItem[] }>(url);
                // Drop stale responses — the user may have switched threads
                // while the request was in flight.
                const current = activeRef.current;
                if (!current || current.kind !== threadKind || current.id !== threadId) return;
                // Dedupe by id in case a poll overlapped a send or another tab.
                const fresh = data.messages.filter((message) => message.id > lastIdRef.current);
                if (fresh.length > 0) {
                    setMessages((previous) => [...previous, ...fresh]);
                    lastIdRef.current = fresh[fresh.length - 1].id;
                }
            } catch {
                // Polling is best-effort; the next tick retries.
            }
        }, MESSAGE_POLL_MS);

        return () => clearInterval(timer);
    }, [active]);

    // Real-time: keep the thread + channel lists (and unread badges) fresh.
    useEffect(() => {
        const timer = setInterval(async () => {
            try {
                const [threadData, channelData] = await Promise.all([
                    api<{ threads: ConversationThread[] }>(route('messages.threads')),
                    api<{ channels: ChannelThread[] }>(route('messages.channels')),
                ]);
                setThreads(threadData.threads);
                setChannels(channelData.channels);
            } catch {
                // Best-effort.
            }
        }, THREAD_POLL_MS);

        return () => clearInterval(timer);
    }, []);

    const openThread = (threadId: number) => {
        router.get(
            route('messages.index', { with: threadId }),
            {},
            { only: ['active', 'active_channel', 'threads', 'channels'], preserveState: true, preserveScroll: true },
        );
    };

    const openChannel = (channelId: number) => {
        router.get(
            route('messages.index', { channel: channelId }),
            {},
            { only: ['active', 'active_channel', 'threads', 'channels'], preserveState: true, preserveScroll: true },
        );
    };

    const send = async () => {
        const body = draft.trim();
        if (!body || sending || !active) return;

        setSending(true);
        try {
            const payload =
                active.kind === 'dm'
                    ? { recipient_id: active.other.id, body }
                    : { channel_id: active.id, body };
            const data = await api<{ conversation_id?: number; channel_id?: number; message: MessageItem }>(
                route('messages.store'),
                {
                    method: 'POST',
                    body: JSON.stringify(payload),
                },
            );
            setMessages((previous) => [...previous, data.message]);
            lastIdRef.current = data.message.id;
            setDraft('');
            const [freshThreads, freshChannels] = await Promise.all([
                api<{ threads: ConversationThread[] }>(route('messages.threads')),
                api<{ channels: ChannelThread[] }>(route('messages.channels')),
            ]);
            setThreads(freshThreads.threads);
            setChannels(freshChannels.channels);
        } catch (error) {
            window.alert(error instanceof Error ? error.message : 'Could not send the message.');
        } finally {
            setSending(false);
        }
    };

    const onDraftKey = (event: KeyboardEvent<HTMLTextAreaElement>) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            void send();
        }
    };

    const startNewChat = async (event: FormEvent) => {
        event.preventDefault();
        if (newSending || !newRecipient || !newBody.trim()) return;

        setNewSending(true);
        try {
            const data = await api<{ conversation_id: number; message: MessageItem }>(
                route('messages.store'),
                {
                    method: 'POST',
                    body: JSON.stringify({ recipient_id: Number(newRecipient), body: newBody.trim() }),
                },
            );
            setNewChatOpen(false);
            setNewBody('');
            setNewRecipient('');
            router.get(
                route('messages.index', { with: data.conversation_id }),
                {},
                { only: ['active', 'active_channel', 'threads', 'channels'], preserveScroll: true },
            );
        } catch (error) {
            window.alert(error instanceof Error ? error.message : 'Could not start the chat.');
        } finally {
            setNewSending(false);
        }
    };

    const sendBroadcast = async (event: FormEvent) => {
        event.preventDefault();
        if (broadcastSending || !broadcastTitle.trim() || !broadcastBody.trim()) return;

        setBroadcastSending(true);
        router.post(
            route('messages.broadcast'),
            { title: broadcastTitle.trim(), body: broadcastBody.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBroadcastOpen(false);
                    setBroadcastTitle('');
                    setBroadcastBody('');
                },
                onFinish: () => setBroadcastSending(false),
            },
        );
    };

    const { auth } = usePage<PageProps>().props;
    const userId = auth.user.id;
    const isChannelActive = active?.kind === 'channel';
    const activeTitle = active
        ? active.kind === 'dm'
            ? active.other.name
            : `# ${active.name}`
        : null;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="text-2xl font-semibold text-white">Messages</h2>
                    <span className="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-white/70">
                        Staff messaging
                    </span>
                    {can_broadcast && (
                        <button
                            type="button"
                            onClick={() => setBroadcastOpen(true)}
                            className="ms-auto rounded-full border border-[var(--app-accent)]/40 bg-[var(--app-accent-soft)] px-4 py-1.5 text-xs font-semibold text-[var(--app-accent-hover)] transition hover:bg-[var(--app-accent)] hover:text-black"
                        >
                            Broadcast to all staff
                        </button>
                    )}
                </div>
            }
        >
            <Head title="Messages" />

            <div className="mx-auto max-w-7xl">
                <div className="grid h-[calc(100dvh-11rem)] min-h-[30rem] gap-4 lg:grid-cols-[21rem_1fr]">
                    {/* Thread list */}
                    <aside
                        className={`liquid-glass flex flex-col overflow-hidden rounded-[1.25rem] ${
                            showList ? 'flex' : 'hidden lg:flex'
                        }`}
                    >
                        <div className="flex items-center justify-between gap-2 border-b border-white/10 px-4 py-3">
                            <p className="text-sm font-semibold uppercase tracking-[0.14em] text-white/60">
                                Staff chat
                            </p>
                            <button
                                type="button"
                                onClick={() => setNewChatOpen(true)}
                                className="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-white/70 transition hover:bg-white/10 hover:text-white"
                            >
                                + New message
                            </button>
                        </div>

                        <div className="flex-1 overflow-y-auto">
                            {/* Channels */}
                            <p className="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-white/35">
                                Channels
                            </p>
                            {channels.length === 0 ? (
                                <p className="px-5 py-3 text-xs text-white/30">No channels yet.</p>
                            ) : (
                                channels.map((channel) => (
                                    <button
                                        key={channel.id}
                                        type="button"
                                        onClick={() => openChannel(channel.id)}
                                        className={`flex w-full items-center gap-3 px-4 py-3 text-start transition hover:bg-white/5 ${
                                            active?.kind === 'channel' && active.id === channel.id
                                                ? 'bg-white/[0.07]'
                                                : ''
                                        }`}
                                    >
                                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--app-accent-soft)] text-base font-bold text-[var(--app-accent-hover)]">
                                            #
                                        </span>
                                        <span className="min-w-0 flex-1">
                                            <span className="flex items-center justify-between gap-2">
                                                <span className="truncate text-sm font-medium text-white">
                                                    {channel.name}
                                                </span>
                                                <span className="shrink-0 text-[11px] text-white/30">
                                                    {fmtRelative(channel.last_message?.at ?? null)}
                                                </span>
                                            </span>
                                            <span className="mt-0.5 flex items-center justify-between gap-2">
                                                <span className="truncate text-xs text-white/45">
                                                    {channel.last_message
                                                        ? `${channel.last_message.sender_id === userId ? 'You: ' : ''}${channel.last_message.body}`
                                                        : (channel.description ?? '')}
                                                </span>
                                                {channel.unread > 0 && (
                                                    <span className="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[var(--app-accent)] px-1.5 text-[10px] font-bold text-black">
                                                        {channel.unread}
                                                    </span>
                                                )}
                                            </span>
                                        </span>
                                    </button>
                                ))
                            )}

                            {/* Conversations */}
                            <p className="px-4 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-[0.14em] text-white/35">
                                Conversations
                            </p>
                            {threads.length === 0 ? (
                                <div className="px-5 py-6 text-center">
                                    <p className="text-sm text-white/50">No conversations yet.</p>
                                    <p className="mt-1 text-xs text-white/30">
                                        Start one with any staff member.
                                    </p>
                                </div>
                            ) : (
                                threads.map((thread) => (
                                    <button
                                        key={thread.id}
                                        type="button"
                                        onClick={() => openThread(thread.id)}
                                        className={`flex w-full items-center gap-3 px-4 py-3 text-start transition hover:bg-white/5 ${
                                            active?.kind === 'dm' && active.id === thread.id ? 'bg-white/[0.07]' : ''
                                        }`}
                                    >
                                        <span
                                            className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold ${avatarColor(
                                                thread.other.id,
                                            )}`}
                                        >
                                            {thread.other.name.charAt(0).toUpperCase()}
                                        </span>
                                        <span className="min-w-0 flex-1">
                                            <span className="flex items-center justify-between gap-2">
                                                <span className="truncate text-sm font-medium text-white">
                                                    {thread.other.name}
                                                </span>
                                                <span className="shrink-0 text-[11px] text-white/30">
                                                    {fmtRelative(thread.updated_at)}
                                                </span>
                                            </span>
                                            <span className="mt-0.5 flex items-center justify-between gap-2">
                                                <span className="truncate text-xs text-white/45">
                                                    {thread.last_message
                                                        ? `${thread.last_message.sender_id === userId ? 'You: ' : ''}${thread.last_message.body}`
                                                        : 'No messages yet'}
                                                </span>
                                                {thread.unread > 0 && (
                                                    <span className="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[var(--app-accent)] px-1.5 text-[10px] font-bold text-black">
                                                        {thread.unread}
                                                    </span>
                                                )}
                                            </span>
                                        </span>
                                    </button>
                                ))
                            )}
                        </div>
                    </aside>

                    {/* Thread pane */}
                    <section
                        className={`liquid-glass flex flex-col overflow-hidden rounded-[1.25rem] ${
                            showList ? 'hidden lg:flex' : 'flex'
                        }`}
                    >
                        {active ? (
                            <>
                                <div className="flex items-center gap-3 border-b border-white/10 px-5 py-3">
                                    <button
                                        type="button"
                                        onClick={() => setShowList(true)}
                                        className="rounded-lg p-1.5 text-white/50 transition hover:bg-white/5 hover:text-white lg:hidden"
                                        aria-label="Back to conversations"
                                    >
                                        <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth={1.8} stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                        </svg>
                                    </button>
                                    {active.kind === 'dm' ? (
                                        <>
                                            <span
                                                className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold ${avatarColor(
                                                    active.other.id,
                                                )}`}
                                            >
                                                {active.other.name.charAt(0).toUpperCase()}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-semibold text-white">
                                                    {active.other.name}
                                                </p>
                                                {active.other.role && (
                                                    <span
                                                        className={`mt-0.5 inline-block rounded-full px-2 py-0.5 text-[10px] font-medium capitalize ${roleChip[active.other.role] ?? 'bg-white/10 text-white/60'}`}
                                                    >
                                                        {active.other.role}
                                                    </span>
                                                )}
                                            </div>
                                        </>
                                    ) : (
                                        <>
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--app-accent-soft)] text-base font-bold text-[var(--app-accent-hover)]">
                                                #
                                            </span>
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-semibold text-white">
                                                    {active.name}
                                                </p>
                                                <p className="mt-0.5 flex items-center gap-1.5 text-[11px] text-white/40">
                                                    <span className="truncate">
                                                        {active.description || 'Staff channel'}
                                                    </span>
                                                    <span className="shrink-0 rounded-full bg-white/10 px-2 py-0.5 text-[10px] font-medium text-white/60">
                                                        {active.member_count} member{active.member_count === 1 ? '' : 's'}
                                                    </span>
                                                </p>
                                            </div>
                                        </>
                                    )}
                                </div>

                                <div ref={scrollRef} className="flex-1 space-y-3 overflow-y-auto px-5 py-5">
                                    {messages.length === 0 ? (
                                        <p className="py-16 text-center text-sm text-white/40">
                                            {isChannelActive
                                                ? `Start the conversation in ${activeTitle ?? 'this channel'}`
                                                : `Say hello to ${(activeTitle ?? 'them').split(' ')[0]} 👋`}
                                        </p>
                                    ) : (
                                        messages.map((message) => {
                                            const mine = message.sender_id === userId;
                                            return (
                                                <div
                                                    key={message.id}
                                                    className={`flex ${mine ? 'justify-end' : 'justify-start'}`}
                                                >
                                                    <div
                                                        className={`max-w-[78%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed ${
                                                            mine
                                                                ? 'rounded-br-md bg-[var(--app-accent)] font-medium text-black'
                                                                : 'rounded-bl-md bg-white/10 text-white/85'
                                                        }`}
                                                    >
                                                        <p className="whitespace-pre-wrap break-words">
                                                            {message.body}
                                                        </p>
                                                        <p
                                                            className={`mt-1 text-[10px] ${
                                                                mine ? 'text-black/50' : 'text-white/35'
                                                            }`}
                                                        >
                                                            {fmtClock(message.created_at)}
                                                            {mine && ` ${receiptLabel(message, isChannelActive ?? false)}`}
                                                        </p>
                                                    </div>
                                                </div>
                                            );
                                        })
                                    )}
                                </div>

                                <div className="border-t border-white/10 p-3">
                                    <div className="flex items-end gap-2 rounded-2xl border border-white/10 bg-white/5 p-2 focus-within:border-[var(--app-accent)]/50">
                                        <textarea
                                            value={draft}
                                            onChange={(event) => setDraft(event.target.value)}
                                            onKeyDown={onDraftKey}
                                            rows={1}
                                            placeholder={`Message ${activeTitle ?? 'the channel'}…`}
                                            className="max-h-32 min-h-[2.5rem] flex-1 resize-none bg-transparent px-2 py-1.5 text-sm text-white placeholder:text-white/30 focus:outline-none"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => void send()}
                                            disabled={sending || !draft.trim()}
                                            className="rounded-xl bg-[var(--app-accent)] px-4 py-2 text-sm font-semibold text-black transition enabled:hover:brightness-110 disabled:opacity-40"
                                        >
                                            {sending ? '…' : 'Send'}
                                        </button>
                                    </div>
                                    <p className="mt-1.5 px-1 text-[11px] text-white/25">
                                        Enter to send · Shift+Enter for a new line
                                    </p>
                                </div>
                            </>
                        ) : (
                            <div className="flex flex-1 flex-col items-center justify-center px-8 text-center">
                                <span className="flex h-14 w-14 items-center justify-center rounded-full bg-white/5 text-2xl">
                                    💬
                                </span>
                                <p className="mt-4 text-base font-medium text-white/70">
                                    Pick a conversation or channel
                                </p>
                                <p className="mt-1 max-w-xs text-sm text-white/40">
                                    DMs with any staff member and shared channels like #staff-room both
                                    arrive here in real time.
                                </p>
                            </div>
                        )}
                    </section>
                </div>
            </div>

            {/* New message modal */}
            <Modal show={newChatOpen} onClose={() => setNewChatOpen(false)} maxWidth="lg">
                <form onSubmit={startNewChat} className="bg-[#141417] p-6">
                    <h3 className="text-lg font-semibold text-white">New message</h3>
                    <p className="mt-0.5 text-sm text-white/45">
                        Message any staff member — teachers, accountants, or the admin.
                    </p>

                    <label className="mt-5 block text-xs font-medium uppercase tracking-wider text-white/50">
                        To
                    </label>
                    <select
                        value={newRecipient}
                        onChange={(event) => setNewRecipient(event.target.value)}
                        className="mt-1.5 w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white focus:border-[var(--app-accent)] focus:outline-none [&>option]:bg-[#141417]"
                    >
                        <option value="" disabled>
                            Choose a staff member…
                        </option>
                        {staff.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name} — {member.role ?? 'staff'}
                            </option>
                        ))}
                    </select>

                    <label className="mt-4 block text-xs font-medium uppercase tracking-wider text-white/50">
                        Message
                    </label>
                    <textarea
                        value={newBody}
                        onChange={(event) => setNewBody(event.target.value)}
                        rows={4}
                        className="mt-1.5 w-full resize-none rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder:text-white/25 focus:border-[var(--app-accent)] focus:outline-none"
                        placeholder="Type your message…"
                    />

                    <div className="mt-5 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setNewChatOpen(false)}
                            className="rounded-lg px-4 py-2 text-sm font-medium text-white/60 transition hover:bg-white/5 hover:text-white"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={newSending || !newRecipient || !newBody.trim()}
                            className="rounded-lg bg-[var(--app-accent)] px-4 py-2 text-sm font-semibold text-black transition enabled:hover:brightness-110 disabled:opacity-40"
                        >
                            {newSending ? 'Sending…' : 'Send'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Broadcast modal */}
            <Modal show={broadcastOpen} onClose={() => setBroadcastOpen(false)} maxWidth="lg">
                <form onSubmit={sendBroadcast} className="bg-[#141417] p-6">
                    <h3 className="text-lg font-semibold text-white">Broadcast to all staff</h3>
                    <p className="mt-0.5 text-sm text-white/45">
                        Sends a notification to every staff member&apos;s bell — teachers and the
                        accountant included.
                    </p>

                    <label className="mt-5 block text-xs font-medium uppercase tracking-wider text-white/50">
                        Title
                    </label>
                    <input
                        value={broadcastTitle}
                        onChange={(event) => setBroadcastTitle(event.target.value)}
                        className="mt-1.5 w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder:text-white/25 focus:border-[var(--app-accent)] focus:outline-none"
                        placeholder="e.g. Staff meeting Friday"
                        maxLength={120}
                    />

                    <label className="mt-4 block text-xs font-medium uppercase tracking-wider text-white/50">
                        Message
                    </label>
                    <textarea
                        value={broadcastBody}
                        onChange={(event) => setBroadcastBody(event.target.value)}
                        rows={4}
                        className="mt-1.5 w-full resize-none rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder:text-white/25 focus:border-[var(--app-accent)] focus:outline-none"
                        placeholder="Write the announcement…"
                        maxLength={2000}
                    />

                    <div className="mt-5 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setBroadcastOpen(false)}
                            className="rounded-lg px-4 py-2 text-sm font-medium text-white/60 transition hover:bg-white/5 hover:text-white"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={broadcastSending || !broadcastTitle.trim() || !broadcastBody.trim()}
                            className="rounded-lg bg-[var(--app-accent)] px-4 py-2 text-sm font-semibold text-black transition enabled:hover:brightness-110 disabled:opacity-40"
                        >
                            {broadcastSending ? 'Sending…' : 'Broadcast'}
                        </button>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
