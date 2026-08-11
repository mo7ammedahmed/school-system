<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\User;
use App\Notifications\SystemAlertNotification;

/**
 * Rings the finance team's bell when an invoice settles — shared by the
 * gateway return flow and the PayTabs webhook so both announce identically.
 */
class PaymentNotifier
{
    public static function settled(Invoice $invoice): void
    {
        $invoice->loadMissing('student:id,first_name,last_name');

        User::permission('finance.view')->get()->each->notify(new SystemAlertNotification(
            'Payment received',
            $invoice->invoice_number.' was paid'.($invoice->student ? ' — '.$invoice->student->full_name : '').'.',
            route('invoices.show', $invoice),
        ));
    }
}
