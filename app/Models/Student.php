<?php

namespace App\Models;

use App\Casts\EncryptedNullable;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(AuditObserver::class)]
class Student extends Model
{
    protected $fillable = [
        'user_id',
        'parent_id',
        'student_number',
        'first_name',
        'last_name',
        'gender',
        'date_of_birth',
        'national_id',
        'guardian_phone',
        'address',
        'status',
        'exam_reminders_enabled',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'exam_reminders_enabled' => 'boolean',
            // National ID is personally-identifying — encrypted at rest (see
            // the EncryptNationalIds migration for the backfill). The cast is
            // null-tolerant because most records have no ID stored.
            'national_id' => EncryptedNullable::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'parent_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function studentFeePlans(): HasMany
    {
        return $this->hasMany(StudentFeePlan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * School classes the student is/was enrolled in (through enrollments).
     */
    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'enrollments')
            ->withPivot('semester_id', 'status', 'enrolled_at')
            ->withTimestamps();
    }

    /**
     * IDs of classes this student is actively enrolled in (any semester, so
     * materials stay accessible even when a new semester isn't flagged yet).
     *
     * @return list<int>
     */
    public function enrolledClassIds(): array
    {
        return $this->enrollments()
            ->where('status', 'active')
            ->pluck('school_class_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Enrollments for the current active semester, if any.
     */
    public function currentEnrollment(): ?Enrollment
    {
        $semester = Semester::active();

        if (! $semester) {
            return null;
        }

        return $this->enrollments()
            ->where('semester_id', $semester->id)
            ->where('status', 'active')
            ->first();
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
