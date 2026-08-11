<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_current',
        'allows_overlap',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'allows_overlap' => 'boolean',
        ];
    }

    /**
     * All semesters belonging to this academic year.
     */
    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    /**
     * Scope the current academic year (single row with is_current = true).
     *
     * Named isCurrent (not current) to avoid colliding with the static
     * AcademicYear::current() helper, which returns a model instance.
     */
    public function scopeIsCurrent($query)
    {
        return $query->where('is_current', true);
    }

    /**
     * Fetch the current academic year, or null when none is flagged.
     */
    public static function current(): ?self
    {
        return static::query()->isCurrent()->first();
    }
}
