<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    use HasFactory;

    #[Fillable(['name', 'slug', 'description', 'is_default'])]
    protected $fillable = ['name', 'slug', 'description', 'is_default'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'channel_members')
            ->withPivot('last_read_message_id')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->latest('id');
    }

    /**
     * Does this user belong in this channel? Default channels compute their
     * audience from roles/permissions; custom channels would manage membership
     * manually (not exposed yet).
     */
    public function qualifies(User $user): bool
    {
        return match ($this->slug) {
            // The admin is the app's superuser — they see every channel, even
            // the teacher-only one.
            'teachers' => $user->hasRole('teacher') || $user->hasRole('admin'),
            'finance' => $user->can('finance.view'),
            default => $user->isStaff(),
        };
    }

    /**
     * Add the user to the channel if they're not already in it. New members
     * join "at now": their read cursor starts at the newest existing message,
     * so old history never floods their unread badge.
     */
    public function ensureMember(User $user): bool
    {
        if ($this->members()->wherePivot('user_id', $user->id)->exists()) {
            return false;
        }

        $lastRead = Message::query()->where('channel_id', $this->id)->max('id');

        $this->members()->attach($user->id, ['last_read_message_id' => $lastRead]);

        return true;
    }

    /**
     * Attach the newest message of each channel as a subquery so the channel
     * list can render previews without an N+1 scan.
     */
    public function scopeWithLatestMessage(Builder $query): Builder
    {
        $latest = Message::query()
            ->whereColumn('channel_id', 'channels.id')
            ->latest('id');

        return $query->addSelect([
            'latest_message_id' => (clone $latest)->select('id')->limit(1),
            'latest_message_body' => (clone $latest)->select('body')->limit(1),
            'latest_message_sender_id' => (clone $latest)->select('sender_id')->limit(1),
            'latest_message_at' => (clone $latest)->select('created_at')->limit(1),
        ]);
    }

    /**
     * Attach how many messages the user has not read yet (their cursor vs
     * every newer message from other members).
     */
    public function scopeWithUnreadCountFor(Builder $query, int $userId): Builder
    {
        return $query->addSelect([
            'unread_count' => Message::query()
                ->selectRaw('count(*)')
                ->whereColumn('channel_id', 'channels.id')
                ->where('sender_id', '!=', $userId)
                ->where('id', '>', ChannelMember::query()
                    ->selectRaw('COALESCE(last_read_message_id, 0)')
                    ->whereColumn('channel_id', 'channels.id')
                    ->where('user_id', $userId)
                    ->limit(1)),
        ]);
    }
}
