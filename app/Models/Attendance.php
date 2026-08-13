<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'student_id',
        'school_class_id',
        'semester_id',
        // 0 = whole-day register; 1…12 = a specific timetable period.
        'period',
        'attendance_date',
        'status',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'period' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
