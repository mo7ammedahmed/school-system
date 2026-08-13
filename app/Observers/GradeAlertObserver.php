<?php

namespace App\Observers;

use App\Models\Grade;
use App\Services\ParentAlerts;

/**
 * Fires a parent alert when a grade is recorded or re-graded — the design
 * document's "grade posted" notification. Alerts are dispatched through
 * ParentAlerts, which skips students without a linked guardian account.
 */
class GradeAlertObserver
{
    public function created(Grade $grade): void
    {
        ParentAlerts::gradePosted($grade);
    }

    public function updated(Grade $grade): void
    {
        ParentAlerts::gradePosted($grade);
    }
}
