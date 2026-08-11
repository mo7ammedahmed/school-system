<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    protected $fillable = [
        'school_class_id',
        'class_subject_id',
        'semester_id',
        'day_of_week',
        'period',
        'room',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'period' => 'integer',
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

    public function scopeForClass(Builder $query, int $schoolClassId): Builder
    {
        return $query->where('school_class_id', $schoolClassId);
    }

    public function scopeForSemester(Builder $query, ?int $semesterId): Builder
    {
        return $query->when($semesterId !== null, fn (Builder $q) => $q->where('semester_id', $semesterId));
    }

    public function getDayLabelAttribute(): string
    {
        return self::DAYS[max($this->day_of_week - 1, 0)] ?? '—';
    }
}
