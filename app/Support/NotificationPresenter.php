<?php

namespace App\Support;

use App\Models\ChannelMember;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns stored database notifications into the shape the frontend expects.
 * Used by the shared middleware snapshot, the bell poll, and the full
 * Notifications page — so the three always agree on titles and bodies.
 */
class NotificationPresenter
{
    /**
     * @return array{id: string, type: string, title: string, body: string, url: ?string, read: bool, created_at: ?string}
     */
    public static function format(DatabaseNotification $notification): array
    {
        $data = (array) $notification->data;

        $type = $data['type'] ?? 'alert';

        $title = match ($type) {
            'message' => ($data['sender_name'] ?? 'A staff member').' messaged you',
            'broadcast' => $data['title'] ?? 'Announcement from admin',
            default => $data['title'] ?? 'New notification',
        };

        $body = match ($type) {
            'message' => $data['preview'] ?? '',
            default => $data['body'] ?? '',
        };

        return [
            'id' => $notification->getKey(),
            'type' => $type,
            'title' => $title,
            'body' => (string) $body,
            // Absolute URLs (e.g. seeded from the CLI where there is no HTTP
            // request root) are normalised to relative paths so navigation
            // works from any host the app is served on.
            'url' => self::toPath($data['url'] ?? null),
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toISOString(),
        ];
    }

    private static function toPath(mixed $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        $path = $parts['path'] ?? '/';
        if (isset($parts['query']) && $parts['query'] !== '') {
            $path .= '?'.$parts['query'];
        }

        return $path;
    }

    /**
     * @return list<array{id: string, type: string, title: string, body: string, url: ?string, read: bool, created_at: ?string}>
     */
    public static function recent(User $user, int $limit = 6): array
    {
        return $user->notifications()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => self::format($notification))
            ->all();
    }

    /**
     * First-paint payload shared to every authenticated page: unread counts
     * (notifications + chat messages), the newest notifications so the bell
     * renders correctly before its first poll completes, the newest unread
     * message (for the arrival toast), and the pending-item counts that feed
     * the management-screen badges.
     *
     * @return array{unread: int, notifications: int, messages: int, recent: list<array<string, mixed>>, latest_message: ?array{id: int, sender_name: string, body: string, channel_name: ?string, channel_id: ?int, conversation_id: ?int, at: ?string}, pending: array{invoices: int, leads: int, quizzes: int, materials: int, exams: int}}
     */
    public static function snapshot(User $user): array
    {
        $notifications = $user->unreadNotifications()->count();
        $messages = Message::unreadCountFor($user->id);

        return [
            'unread' => $notifications + $messages,
            'notifications' => $notifications,
            'messages' => $messages,
            'recent' => self::recent($user),
            'latest_message' => self::latestMessage($user),
            'pending' => PendingCounts::for($user),
        ];
    }

    /**
     * The newest unread message waiting for the user — a 1:1 DM or a channel
     * message — so the arrival toast can name the sender. Students and parents
     * can never be messaged, so their snapshot skips these queries entirely.
     *
     * @return array{id: int, sender_name: string, body: string, channel_name: ?string, channel_id: ?int, conversation_id: ?int, at: ?string}|null
     */
    private static function latestMessage(User $user): ?array
    {
        if (! $user->can('messages.manage')) {
            return null;
        }

        $dm = Message::query()
            ->with('sender:id,name')
            ->whereIn('conversation_id', Conversation::query()->forUser($user->id)->select('id'))
            ->unreadFor($user->id)
            ->latest('id')
            ->first();

        // Channel unread is cursor-based (mirroring Message::unreadCountFor): a
        // message counts when its id sits past the member's read cursor.
        $memberships = ChannelMember::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('channel_id');

        $channel = null;
        if ($memberships->isNotEmpty()) {
            $channel = Message::query()
                ->with(['sender:id,name', 'channel:id,name'])
                ->whereIn('channel_id', $memberships->keys())
                ->where('sender_id', '!=', $user->id)
                ->latest('id')
                ->first();

            if ($channel) {
                $cursor = (int) ($memberships[$channel->channel_id]->last_read_message_id ?? 0);
                if ($cursor >= $channel->id) {
                    $channel = null;
                }
            }
        }

        $newest = match (true) {
            $dm && $channel => $dm->id > $channel->id ? $dm : $channel,
            (bool) $dm => $dm,
            (bool) $channel => $channel,
            default => null,
        };

        if (! $newest) {
            return null;
        }

        return [
            'id' => $newest->id,
            'sender_name' => $newest->sender?->name ?? 'Staff',
            'body' => Str::limit((string) $newest->body, 140),
            'channel_name' => $newest->channel?->name,
            // Deep-link targets so the toast can open the exact thread, not
            // just the hub (DMs via ?with=, channels via ?channel=).
            'channel_id' => $newest->channel?->id !== null ? (int) $newest->channel_id : null,
            'conversation_id' => $newest->conversation_id !== null ? (int) $newest->conversation_id : null,
            'at' => $newest->created_at?->toISOString(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function page(Collection $notifications): array
    {
        return $notifications
            ->map(fn (DatabaseNotification $notification): array => self::format($notification))
            ->all();
    }
}
