<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    public const TYPES = ['midterm', 'final', 'quiz'];

    public const STATUSES = ['scheduled', 'in_progress', 'completed'];

    protected $fillable = [
        'school_class_id',
        'class_subject_id',
        'semester_id',
        'title',
        'exam_type',
        'exam_date',
        'start_time',
        'end_time',
        'room',
        'notes',
        'status',
        'max_score',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'max_score' => 'decimal:2',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(ExamReminder::class);
    }

    public function scopeForClass(Builder $query, int $schoolClassId): Builder
    {
        return $query->where('school_class_id', $schoolClassId);
    }

    public function scopeForSemester(Builder $query, ?int $semesterId): Builder
    {
        return $query->when($semesterId !== null, fn (Builder $q) => $q->where('semester_id', $semesterId));
    }
}
