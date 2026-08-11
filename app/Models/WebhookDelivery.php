<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per provider webhook / IPN hit — the troubleshooting log shown
 * on the Gateway screen. The Laravel log only carries failures; this table
 * records every delivery with its outcome so a payment that never settled
 * can be traced ("did PayTabs even call us? what did it say?").
 */
class WebhookDelivery extends Model
{
    protected $fillable = [
        'provider',
        'tran_ref',
        'cart_id',
        'invoice_number',
        'status',
        'ip_address',
    ];
}
