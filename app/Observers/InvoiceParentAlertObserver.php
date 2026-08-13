<?php

namespace App\Observers;

use App\Models\Invoice;
use App\Services\ParentAlerts;

/**
 * Fires a parent alert whenever an invoice is issued (created through any
 * path — manual, plan assignment, payment flow) so parents hear about new
 * fees immediately. Alert dispatch skips students without a linked guardian.
 */
class InvoiceParentAlertObserver
{
    public function created(Invoice $invoice): void
    {
        ParentAlerts::invoiceIssued($invoice);
    }
}
