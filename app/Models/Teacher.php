<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = [
        'user_id',
        'employee_number',
        'first_name',
        'last_name',
        'phone',
        'email',
        'specialization',
        'hire_date',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The class-subject assignments this teacher teaches.
     */
    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'teacher_id');
    }

    /**
     * The (class, subject) pairs this teacher is assigned to teach.
     *
     * @return list<array{school_class_id: int, subject_id: int}>
     */
    public function teachingPairs(): array
    {
        return $this->classSubjects()
            ->whereNotNull('subject_id')
            ->get(['school_class_id', 'subject_id'])
            ->map(fn (ClassSubject $cs) => [
                'school_class_id' => (int) $cs->school_class_id,
                'subject_id' => (int) $cs->subject_id,
            ])
            ->all();
    }

    /**
     * Whether this teacher teaches the given class + subject combination.
     */
    public function teaches(int $schoolClassId, int $subjectId): bool
    {
        return $this->classSubjects()
            ->where('school_class_id', $schoolClassId)
            ->where('subject_id', $subjectId)
            ->exists();
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
