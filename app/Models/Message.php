<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    #[Fillable(['conversation_id', 'channel_id', 'sender_id', 'body', 'read_at'])]
    protected $fillable = ['conversation_id', 'channel_id', 'sender_id', 'body', 'read_at'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Messages the given user has received but not yet read.
     */
    public function scopeUnreadFor(Builder $query, int $userId): Builder
    {
        return $query
            ->where('sender_id', '!=', $userId)
            ->whereNull('read_at');
    }

    /**
     * Total unread messages across every 1:1 conversation AND every channel
     * the user belongs to — this is what feeds the bell's badge.
     */
    public static function unreadCountFor(int $userId): int
    {
        $dmUnread = static::query()
            ->whereIn('conversation_id', Conversation::query()->forUser($userId)->select('id'))
            ->unreadFor($userId)
            ->count();

        $memberships = ChannelMember::query()
            ->where('user_id', $userId)
            ->get()
            ->keyBy('channel_id');

        $channelUnread = static::query()
            ->whereIn('channel_id', $memberships->keys())
            ->where('sender_id', '!=', $userId)
            ->get()
            ->filter(function (Message $message) use ($memberships) {
                $lastRead = $memberships[$message->channel_id]->last_read_message_id;

                return $lastRead === null || $message->id > $lastRead;
            })
            ->count();

        return $dmUnread + $channelUnread;
    }
}
