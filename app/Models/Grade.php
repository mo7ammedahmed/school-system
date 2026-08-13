<?php

namespace App\Models;

use App\Observers\AuditObserver;
use App\Observers\GradeAlertObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy([AuditObserver::class, GradeAlertObserver::class])]
class Grade extends Model
{
    protected $fillable = [
        'student_id',
        'class_subject_id',
        'semester_id',
        'grade_type',
        'title',
        'score',
        'max_score',
        'graded_at',
        'remark',
        'exam_result_id',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'graded_at' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /**
     * Percentage of the max score (0-100), useful for reports.
     */
    public function percentage(): float
    {
        if ((float) $this->max_score <= 0) {
            return 0.0;
        }

        return round(((float) $this->score / (float) $this->max_score) * 100, 2);
    }
}
