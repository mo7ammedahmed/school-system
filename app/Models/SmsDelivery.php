<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One row per SMS send attempt — the delivery log the design document asks
 * for. Every attempt (successful or not) is recorded so delivery can be
 * audited and failed messages retried.
 */
class SmsDelivery extends Model
{
    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'notifiable_type',
        'notifiable_id',
        'phone',
        'provider',
        'message',
        'status',
        'external_id',
        'error',
    ];

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }
}
