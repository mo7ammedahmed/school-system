<?php

namespace App\Observers;

use App\Models\Invoice;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Keeps the notification bell free of dead links: when an invoice is deleted,
 * any "payment received" notifications pointing at it are pruned too —
 * otherwise finance staff click a stale bell item and land on a 404 for a
 * record that no longer exists.
 */
class InvoiceNotificationsObserver
{
    public function deleted(Invoice $invoice): void
    {
        DatabaseNotification::query()
            ->where(function ($query) use ($invoice) {
                $query->where('data->url', 'like', '%/invoices/'.$invoice->id)
                    ->orWhere('data->url', 'like', '%/invoices/'.$invoice->id.'?%');
            })
            ->delete();
    }
}
