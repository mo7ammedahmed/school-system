<?php

namespace App\Http\Controllers;

use App\Mail\StaffBroadcastMail;
use App\Models\Channel;
use App\Models\ChannelMember;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Notifications\StaffBroadcastNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    /**
     * Messages hub: thread list + (optionally) an open conversation.
     *
     * The ?with=<conversation> query opens a thread directly (used by the
     * bell's "X messaged you" links). Only staff can reach this route.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $active = null;
        if ($request->filled('with')) {
            $conversation = Conversation::findOrFail($request->integer('with'));
            $this->authorizeAccess($conversation);

            $messages = $conversation->messages()
                ->with('sender:id,name')
                ->limit(100)
                ->get()
                ->sortBy('id')
                ->values();

            Message::query()
                ->where('conversation_id', $conversation->id)
                ->unreadFor($user->id)
                ->update(['read_at' => now()]);

            $other = $conversation->user_a_id === $user->id ? $conversation->userB : $conversation->userA;

            $active = [
                'id' => $conversation->id,
                'other' => $this->userBrief($other),
                'messages' => $messages->map(fn (Message $message): array => $this->messageBrief($message))->all(),
            ];
        }

        // ?channel=<id> opens a staff channel directly (bell/thread links).
        $activeChannel = null;
        if ($request->filled('channel')) {
            $channel = Channel::findOrFail($request->integer('channel'));
            $this->authorizeChannel($channel);
            $activeChannel = $this->channelPayload($channel, $user);
        }

        return Inertia::render('Messages/Index', [
            'threads' => $this->threadsFor($user),
            'channels' => $this->channelsFor($user),
            'active' => $active,
            'active_channel' => $activeChannel,
            'staff' => $this->staffList($user),
            'can_broadcast' => $user->can('messages.broadcast'),
        ]);
    }

    /**
     * JSON thread list — the page's left pane refreshes on a poll.
     */
    public function threads(Request $request): JsonResponse
    {
        return response()->json(['threads' => $this->threadsFor($request->user())]);
    }

    /**
     * JSON messages for one conversation. Pass ?after_id= to fetch only the
     * newer ones — that is how the chat window goes real-time while it is open.
     * Every fetch marks the other side's messages as read.
     */
    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($conversation);

        $afterId = $request->integer('after_id');

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->when($afterId > 0, fn (Builder $query) => $query->where('id', '>', $afterId))
            ->when($afterId <= 0, fn (Builder $query) => $query->limit(100))
            ->get()
            ->sortBy('id')
            ->values();

        Message::query()
            ->where('conversation_id', $conversation->id)
            ->unreadFor($request->user()->id)
            ->update(['read_at' => now()]);

        return response()->json([
            'messages' => $messages->map(fn (Message $message): array => $this->messageBrief($message))->all(),
        ]);
    }

    /**
     * Send a message. Creates the conversation if it is the first message.
     * Recipient must be a different staff member — students and parents can
     * never be messaged, and the check runs server-side on every send.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recipient_id' => ['sometimes', 'required_without:channel_id', 'integer', 'exists:users,id'],
            'channel_id' => ['sometimes', 'required_without:recipient_id', 'integer', 'exists:channels,id'],
            // No type rule on purpose: the global TrimStrings middleware trims
            // whitespace-only bodies to null, which would fail a 'string' rule
            // and route through the session-flash redirect path. Blank bodies
            // are rejected explicitly below, so this endpoint always answers JSON.
            'body' => ['sometimes', 'max:2000'],
        ]);

        // Whitespace-only (or absent) bodies are rejected after trimming — the
        // UI guards this too, but the endpoint must never store a blank line.
        if (trim((string) ($validated['body'] ?? '')) === '') {
            return response()->json(['message' => 'The message cannot be empty.'], 422);
        }

        $sender = $request->user();

        // Channel message? The sender must belong (qualifies + joins), and the
        // channel routes are staff-only anyway.
        if (! empty($validated['channel_id'])) {
            $channel = Channel::findOrFail($validated['channel_id']);
            $this->authorizeChannel($channel);

            $message = $channel->messages()->create([
                'sender_id' => $sender->id,
                'body' => trim($validated['body']),
            ]);

            // The sender's cursor rides along so their own message is never
            // unread to themselves.
            ChannelMember::updateOrCreate(
                ['channel_id' => $channel->id, 'user_id' => $sender->id],
                ['last_read_message_id' => $message->id],
            );

            return response()->json([
                'channel_id' => $channel->id,
                'message' => $this->messageBrief($message),
            ], 201);
        }

        $recipient = User::findOrFail($validated['recipient_id']);

        if ($recipient->id === $sender->id || ! $recipient->isStaff()) {
            abort(422, 'You can only message other staff members.');
        }

        $conversation = Conversation::between($sender->id, $recipient->id);

        $message = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => trim($validated['body']),
        ]);

        $conversation->update(['last_message_at' => now()]);

        $recipient->notify(new NewMessageNotification(
            $conversation,
            $sender,
            Str::limit(trim($validated['body']), 120),
        ));

        return response()->json([
            'conversation_id' => $conversation->id,
            'message' => $this->messageBrief($message),
        ], 201);
    }

    /**
     * Admin → all staff broadcast. Emails every staff member and lands the
     * same announcement in their bell (the Messages hub link lives in both).
     */
    public function broadcast(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $staff = User::permission('messages.manage')->get();
        $schoolName = (string) (Setting::get('school_name') ?? 'School');

        foreach ($staff as $member) {
            $member->notify(new StaffBroadcastNotification(
                $validated['title'],
                $validated['body'],
                $request->user()->name,
            ));

            Mail::to($member->email)->send(new StaffBroadcastMail(
                $validated['title'],
                $validated['body'],
                $request->user()->name,
                $schoolName,
            ));
        }

        return Redirect::back()->with(
            'success',
            'Broadcast sent to '.$staff->count().' staff member'.($staff->count() === 1 ? '' : 's').' by email and in-app bell.',
        );
    }

    /**
     * Mark every message in a conversation as read (used on thread switch).
     */
    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeAccess($conversation);

        Message::query()
            ->where('conversation_id', $conversation->id)
            ->unreadFor($request->user()->id)
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /**
     * JSON channel list — the hub's channels section refreshes on a poll.
     */
    public function channels(Request $request): JsonResponse
    {
        return response()->json(['channels' => $this->channelsFor($request->user())]);
    }

    /**
     * JSON messages for one staff channel. Same contract as show(): pass
     * ?after_id= for only the newer ones. Opening a channel advances the
     * member's read cursor, and every message carries a live "read by N"
     * count computed from the members' cursors.
     */
    public function channelShow(Request $request, Channel $channel): JsonResponse
    {
        $this->authorizeChannel($channel);

        return response()->json($this->channelPayload($channel, $request->user(), $request->integer('after_id')));
    }

    /**
     * Advance the member's cursor to the newest channel message (used on
     * thread switch, mirrors markRead for 1:1 conversations).
     */
    public function markChannelRead(Request $request, Channel $channel): JsonResponse
    {
        $this->authorizeChannel($channel);

        $newest = (int) Message::query()->where('channel_id', $channel->id)->max('id');

        ChannelMember::updateOrCreate(
            ['channel_id' => $channel->id, 'user_id' => $request->user()->id],
            ['last_read_message_id' => $newest],
        );

        return response()->json(['ok' => true]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function threadsFor(User $user): array
    {
        return Conversation::query()
            ->forUser($user->id)
            ->with(['userA:id,name', 'userB:id,name', 'userA.roles:id,name', 'userB.roles:id,name'])
            ->withLatestMessage()
            ->withUnreadCount($user->id)
            ->orderByDesc('last_message_at')
            ->get()
            ->map(function (Conversation $conversation) use ($user) {
                $other = $conversation->user_a_id === $user->id
                    ? $conversation->userB
                    : $conversation->userA;

                return [
                    'id' => $conversation->id,
                    'other' => $this->userBrief($other),
                    'last_message' => $conversation->latest_message_id ? [
                        'id' => (int) $conversation->latest_message_id,
                        'body' => (string) $conversation->latest_message_body,
                        'sender_id' => (int) $conversation->latest_message_sender_id,
                        'at' => optional($conversation->latest_message_at)->toISOString(),
                    ] : null,
                    'unread' => (int) $conversation->unread_count,
                    'updated_at' => $conversation->last_message_at?->toISOString(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, email: string, role: ?string}>
     */
    private function staffList(User $user): array
    {
        return User::query()
            ->permission('messages.manage')
            ->with('roles:id,name')
            ->whereKeyNot($user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $member): array => [
                ...$this->userBrief($member),
                'email' => $member->email,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{id: int, name: string, role: ?string}
     */
    private function userBrief(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->primaryRole(),
        ];
    }

    /**
     * @return array{id: int, sender_id: int, sender_name: string, body: string, read_at: ?string, created_at: ?string}
     */
    private function messageBrief(Message $message): array
    {
        return [
            'id' => $message->id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender?->name ?? 'Staff',
            'body' => $message->body,
            'read_at' => $message->read_at?->toISOString(),
            'created_at' => $message->created_at?->toISOString(),
        ];
    }

    private function authorizeAccess(Conversation $conversation): void
    {
        $userId = auth()->id();

        if ($conversation->user_a_id !== $userId && $conversation->user_b_id !== $userId) {
            abort(403, 'Not your conversation.');
        }
    }

    /**
     * Channels the user qualifies for, with preview + unread. A user sees a
     * channel as soon as they qualify for it; joining happens on first open.
     *
     * @return list<array<string, mixed>>
     */
    private function channelsFor(User $user): array
    {
        return Channel::query()
            ->withCount('members')
            ->withLatestMessage()
            ->withUnreadCountFor($user->id)
            ->orderBy('name')
            ->get()
            ->filter(fn (Channel $channel): bool => $channel->qualifies($user))
            ->map(function (Channel $channel): array {
                return [
                    'id' => $channel->id,
                    'name' => $channel->name,
                    'slug' => $channel->slug,
                    'description' => $channel->description,
                    'member_count' => (int) $channel->members_count,
                    'last_message' => $channel->latest_message_id ? [
                        'id' => (int) $channel->latest_message_id,
                        'body' => (string) $channel->latest_message_body,
                        'sender_id' => (int) $channel->latest_message_sender_id,
                        'at' => optional($channel->latest_message_at)->toISOString(),
                    ] : null,
                    'unread' => (int) $channel->unread_count,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The messages of one channel plus the member/read-receipt context, with
     * the caller's read cursor advanced to the newest message shown.
     *
     * @return array<string, mixed>
     */
    private function channelPayload(Channel $channel, User $user, int $afterId = 0): array
    {
        $messages = $channel->messages()
            ->with('sender:id,name')
            ->when($afterId > 0, fn (Builder $query) => $query->where('id', '>', $afterId)->limit(100))
            ->when($afterId <= 0, fn (Builder $query) => $query->limit(100))
            ->get()
            ->sortBy('id')
            ->values();

        // The cursor always tracks the channel-wide newest message, never the
        // fetched window: an idle poll (after_id beyond the newest) returns no
        // rows, and resetting the cursor from an empty set would mark every
        // message unread again.
        $newestId = (int) Message::query()->where('channel_id', $channel->id)->max('id');

        // The caller is looking at the channel right now — advance their cursor
        // on every fetch (polling included). This happens BEFORE the receipts
        // are computed so the viewer's own read state is reflected in the
        // counts they see.
        ChannelMember::updateOrCreate(
            ['channel_id' => $channel->id, 'user_id' => $user->id],
            ['last_read_message_id' => $newestId],
        );

        $cursors = ChannelMember::query()
            ->where('channel_id', $channel->id)
            ->pluck('last_read_message_id', 'user_id');

        $memberIds = ChannelMember::query()
            ->where('channel_id', $channel->id)
            ->pluck('user_id');

        return [
            'id' => $channel->id,
            'name' => $channel->name,
            'slug' => $channel->slug,
            'description' => $channel->description,
            'member_count' => $memberIds->count(),
            'messages' => $messages->map(function (Message $message) use ($cursors, $memberIds): array {
                $brief = $this->messageBrief($message);

                // "Read by N of M" — every member except the sender whose
                // cursor has passed this message.
                $read = 0;
                foreach ($memberIds as $memberId) {
                    if ((int) $memberId === $message->sender_id) {
                        continue;
                    }
                    if ((int) ($cursors[$memberId] ?? 0) >= $message->id) {
                        $read++;
                    }
                }

                $brief['read_count'] = $read;
                $brief['member_count'] = $memberIds->count();

                return $brief;
            })->all(),
        ];
    }

    /**
     * The user must qualify for the channel; the first access joins them.
     */
    private function authorizeChannel(Channel $channel): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $channel->qualifies($user)) {
            abort(403, 'Not in this channel.');
        }

        $channel->ensureMember($user);
    }
}
