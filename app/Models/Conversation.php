<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    #[Fillable(['user_a_id', 'user_b_id', 'last_message_at'])]
    protected $fillable = ['user_a_id', 'user_b_id', 'last_message_at'];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * Find (or create) the canonical conversation between two users.
     * user_a is always the lower user id, so (1,2) and (2,1) share one row.
     */
    public static function between(int $firstId, int $secondId): self
    {
        $a = min($firstId, $secondId);
        $b = max($firstId, $secondId);

        return self::firstOrCreate(
            ['user_a_id' => $a, 'user_b_id' => $b],
            ['user_a_id' => $a, 'user_b_id' => $b],
        );
    }

    public function userA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_a_id');
    }

    public function userB(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_b_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->latest('id');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId) {
            $q->where('user_a_id', $userId)->orWhere('user_b_id', $userId);
        });
    }

    /**
     * The other participant from the given user's point of view.
     */
    public function otherParticipant(int $userId): ?User
    {
        $otherId = $this->user_a_id === $userId ? $this->user_b_id : $this->user_a_id;

        return $otherId ? User::find($otherId) : null;
    }

    /**
     * Attach the newest message of each conversation as a subquery, so a
     * thread list can render previews without an N+1 scan of messages.
     */
    public function scopeWithLatestMessage(Builder $query): Builder
    {
        $latest = Message::query()
            ->whereColumn('conversation_id', 'conversations.id')
            ->latest('id');

        return $query->addSelect([
            'latest_message_id' => (clone $latest)->select('id')->limit(1),
            'latest_message_body' => (clone $latest)->select('body')->limit(1),
            'latest_message_sender_id' => (clone $latest)->select('sender_id')->limit(1),
            'latest_message_at' => (clone $latest)->select('created_at')->limit(1),
        ]);
    }

    /**
     * Attach how many messages the given user has not read yet.
     */
    public function scopeWithUnreadCount(Builder $query, int $userId): Builder
    {
        return $query->addSelect([
            'unread_count' => Message::query()
                ->selectRaw('count(*)')
                ->whereColumn('conversation_id', 'conversations.id')
                ->where('sender_id', '!=', $userId)
                ->whereNull('read_at'),
        ]);
    }
}
