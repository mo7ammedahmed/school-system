<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    public const AUDIENCES = ['all', 'students', 'parents', 'teachers'];

    protected $fillable = [
        'title',
        'body',
        'audience',
        'author_id',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Only published announcements (drafts have a null published_at).
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    /**
     * Announcements that reach the given audience key ('all' reaches everyone).
     */
    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('audience', 'all')->orWhere('audience', $audience));
    }
}
