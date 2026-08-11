<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Quiz extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const SCORE_POLICY_BEST = 'best';

    public const SCORE_POLICY_LAST = 'last';

    protected $fillable = [
        'title',
        'description',
        'subject_id',
        'school_class_id',
        'semester_id',
        'teacher_id',
        'duration_minutes',
        'max_attempts',
        'score_policy',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'max_attempts' => 'integer',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Sum of all question points.
     */
    public function totalPoints(): float
    {
        return (float) $this->questions()->sum('points');
    }

    /**
     * How many completed attempts (submitted or graded) a student has used.
     */
    public function attemptsUsed(int $studentId): int
    {
        return $this->attempts()
            ->where('student_id', $studentId)
            ->where('status', '!=', QuizAttempt::STATUS_IN_PROGRESS)
            ->count();
    }

    /**
     * Whether a student can still start another attempt (unlimited when null).
     */
    public function attemptsExhausted(int $studentId): bool
    {
        return $this->max_attempts !== null
            && $this->attemptsUsed($studentId) >= $this->max_attempts;
    }

    /**
     * Which completed attempt represents a student under this quiz's score
     * policy: the highest-scoring one (best) or the most recently submitted
     * one (last). Returns null when no scored attempt exists for 'best'.
     *
     * @param  Collection<int, QuizAttempt>  $attempts  completed attempts
     */
    public function policyAttempt(Collection $attempts): ?QuizAttempt
    {
        if ($this->score_policy === self::SCORE_POLICY_BEST) {
            return $attempts
                ->filter(fn ($a) => $a->score !== null)
                ->sortByDesc(fn ($a) => (float) $a->score)
                ->first();
        }

        return $attempts->sortByDesc(fn ($a) => $a->submitted_at)->first();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status === self::STATUS_PUBLISHED ? 'Published' : 'Draft';
    }
}
