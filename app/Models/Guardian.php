<?php

namespace App\Models;

use App\Casts\EncryptedNullable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guardian extends Model
{
    /**
     * The table associated with the model.
     *
     * "Parent" is a PHP reserved word, so the model is named Guardian
     * while the table keeps the plan's "parents" name.
     */
    protected $table = 'parents';

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'phone',
        'email',
        'national_id',
    ];

    protected function casts(): array
    {
        return [
            // National ID is personally-identifying — encrypted at rest (see
            // the EncryptNationalIds migration for the backfill). Null-tolerant
            // because most records have no ID stored.
            'national_id' => EncryptedNullable::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Children (students) linked to this parent.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'parent_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
