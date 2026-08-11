<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_GRADED = 'graded';

    protected $fillable = [
        'quiz_id',
        'user_id',
        'student_id',
        'started_at',
        'submitted_at',
        'score',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }

    /**
     * Whether every answer has been awarded points (i.e. fully graded).
     */
    public function isFullyGraded(): bool
    {
        $answers = $this->answers;

        return $answers->isNotEmpty()
            && $answers->every(fn (QuizAnswer $answer) => $answer->points_earned !== null);
    }

    /**
     * Recompute the score from awarded points and mark graded when complete.
     */
    public function refreshScore(): void
    {
        $score = (float) $this->answers()->sum('points_earned');

        $this->update([
            'score' => $score,
            'status' => self::STATUS_GRADED,
        ]);
    }
}
