<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ParentAlertNotification;

/**
 * Automatic parent notifications (design doc §8): absence, grade posted,
 * invoice issued, new announcement. Each alert lands in the parent's bell
 * AND — through ParentAlertNotification's SMS channel — on their linked
 * guardian phone when one is configured.
 *
 * Students without a linked guardian account are skipped silently: there is
 * nobody to notify. SMS delivery itself is provider-gated (config/sms.php)
 * and every attempt is recorded in the sms_deliveries delivery log.
 */
class ParentAlerts
{
    /**
     * A student was marked absent (transition only — the caller decides).
     */
    public static function absence(Student $student, string $date, string $className, ?int $period = null): void
    {
        $context = $className.($period && $period > 0 ? " · Period {$period}" : '');

        self::toGuardians(
            $student,
            'Attendance alert',
            "{$student->full_name} was marked absent on {$date} ({$context}). Please contact the school.",
            route('attendance.my'),
        );
    }

    /**
     * A grade was recorded or re-graded.
     */
    public static function gradePosted(Grade $grade): void
    {
        $student = $grade->student;

        if (! $student) {
            return;
        }

        $subject = $grade->classSubject?->subject?->name ?? 'Subject';
        $title = trim((string) ($grade->title ?? '')) !== ''
            ? (string) $grade->title
            : "{$subject} grade";

        self::toGuardians(
            $student,
            'New grade',
            "{$student->full_name}'s {$subject} grade is {$grade->score} / {$grade->max_score} — {$title}.",
            route('grades.index'),
        );
    }

    /**
     * A new invoice was issued to a student.
     */
    public static function invoiceIssued(Invoice $invoice): void
    {
        $student = $invoice->student;

        if (! $student) {
            return;
        }

        $amount = number_format((float) $invoice->amount, 2);

        self::toGuardians(
            $student,
            'Invoice issued',
            "Invoice {$invoice->invoice_number} for {$amount} SAR was issued to {$student->full_name}. Payment is due by ".($invoice->due_date?->format('Y-m-d') ?? 'the due date').'.',
            route('payments.index'),
        );
    }

    /**
     * A new announcement was published to the school community. Reaches every
     * parent account; the SMS carries the title plus a short excerpt.
     */
    public static function announcement(Announcement $announcement): void
    {
        foreach (User::role('parent')->get() as $user) {
            $excerpt = mb_substr((string) $announcement->body, 0, 120);

            $user->notify(new ParentAlertNotification(
                'Announcement',
                $announcement->title.($excerpt !== '' ? ' — '.$excerpt : ''),
                route('dashboard'),
            ));
        }
    }

    /**
     * Notify the student's linked guardian account (bell + SMS), when one
     * exists.
     */
    private static function toGuardians(Student $student, string $title, string $body, ?string $url): void
    {
        $guardian = $student->guardian;

        if (! $guardian?->user_id) {
            return;
        }

        Guardian::query()
            ->whereKey($guardian->getKey())
            ->with('user')
            ->first()
            ?->user
            ?->notify(new ParentAlertNotification($title, $body, $url));
    }
}
