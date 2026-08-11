<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;

/**
 * Records every create / update / delete on the models the system design
 * designates for audit (grades, invoices and student records), plus a
 * dedicated "paid" event when an invoice moves to paid — the payments
 * lifecycle, since payments live on the invoice itself.
 *
 * Attached via #[ObservedBy] on Student, Invoice and Grade.
 *
 * The log is a hand-rolled trail (no package): who did what, when, from
 * where, and which values changed. Sensitive fields (national_id) are
 * redacted — the audit log must never duplicate decrypted PII.
 */
class AuditObserver
{
    /**
     * Attribute keys never written into the log values.
     *
     * @var list<string>
     */
    private const REDACTED = ['national_id'];

    public function created(Model $model): void
    {
        $this->record($model, 'created', new: $this->values($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = array_diff_key($model->getChanges(), ['updated_at' => true]);

        if ($changes === []) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $key) {
            if (in_array($key, self::REDACTED, true)) {
                continue;
            }

            $old[$key] = $model->getOriginal($key);
        }

        $new = $this->values($changes);

        // Payments are invoice lifecycle events — the transition to paid gets
        // its own event so the ledger reads "paid", not just "updated".
        if ($model instanceof Invoice && ($changes['status'] ?? null) === Invoice::STATUS_PAID) {
            $this->record($model, 'paid', $old, $new);

            return;
        }

        $this->record($model, 'updated', $old, $new);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', old: $this->values($model->getAttributes()));
    }

    /**
     * Persist one audit entry with the current actor + context.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function record(Model $model, string $event, array $old = [], array $new = []): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'event' => $event,
            'description' => $this->description($model, $event, $old, $new),
            'old_values' => $old !== [] ? $old : null,
            'new_values' => $new !== [] ? $new : null,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Human-readable summary shown in the audit trail list.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function description(Model $model, string $event, array $old, array $new): string
    {
        if ($model instanceof Invoice && $event === 'paid') {
            $method = (string) ($new['payment_method'] ?? '');

            return 'Invoice '.$model->invoice_number.' marked paid'.($method !== '' ? ' ('.$method.')' : '');
        }

        $diff = $event === 'updated' ? $this->diffSummary($old, $new) : '';

        return ucfirst($this->label($model)).' '.$event.($diff !== '' ? ' — '.$diff : '');
    }

    /**
     * Short label identifying the record for the log list.
     */
    private function label(Model $model): string
    {
        return match (true) {
            $model instanceof Student => 'Student '.trim(($model->first_name ?? '').' '.($model->last_name ?? ''))
                .' ('.($model->student_number ?? '#'.$model->getKey()).')',
            $model instanceof Invoice => 'Invoice '.$model->invoice_number,
            $model instanceof Grade => 'Grade '.($model->title !== null && $model->title !== '' ? '"'.$model->title.'" ' : '')
                .'('.$model->grade_type.') — student #'.$model->student_id,
            default => class_basename($model).' #'.$model->getKey(),
        };
    }

    /**
     * Compact "key: old → new" summary of the changed attributes.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function diffSummary(array $old, array $new): string
    {
        $parts = [];

        foreach ($new as $key => $value) {
            if (in_array($key, self::REDACTED, true)) {
                continue;
            }

            $previous = $old[$key] ?? null;

            if ((string) $previous === (string) $value) {
                continue;
            }

            $parts[] = $key.': '.$this->format($previous).' → '.$this->format($value);
        }

        $summary = implode(' · ', array_slice($parts, 0, 5));

        return count($parts) > 5 ? $summary.' …' : $summary;
    }

    /**
     * Filter sensitive keys out of a captured attribute set.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function values(array $attributes): array
    {
        return array_diff_key($attributes, array_flip(self::REDACTED));
    }

    private function format(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '[]';
        }

        return (string) $value;
    }
}
