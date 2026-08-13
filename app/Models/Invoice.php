<?php

namespace App\Models;

use App\Observers\AuditObserver;
use App\Observers\InvoiceNotificationsObserver;
use App\Observers\InvoiceParentAlertObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

#[ObservedBy([AuditObserver::class, InvoiceNotificationsObserver::class, InvoiceParentAlertObserver::class])]
class Invoice extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_VOID = 'void';

    protected $fillable = [
        'invoice_number',
        'student_id',
        'semester_id',
        'fee_plan_id',
        'amount',
        'status',
        'due_date',
        'paid_at',
        'payment_method',
        'gateway_ref',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date:Y-m-d',
            'paid_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Mark the invoice as paid and persist a payment method/ref.
     */
    public function markPaid(string $method, ?string $gatewayRef = null, ?string $notes = null): void
    {
        // A plain update on purpose: this also records the payment trace on
        // an invoice that is already paid (e.g. admin marking an offline
        // payment). Double settlement is prevented by the callers — the
        // webhook skips paid invoices and the return flow announces only on
        // the pending → paid transition.
        $this->update([
            'status' => self::STATUS_PAID,
            'paid_at' => now(),
            'payment_method' => $method,
            'gateway_ref' => $gatewayRef,
            'notes' => $notes ?? $this->notes,
        ]);
    }

    /**
     * Void the invoice (e.g. when a plan assignment is removed).
     */
    public function void(?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_VOID,
            'notes' => $reason ? trim(($this->notes ? $this->notes.' ' : '').$reason) : $this->notes,
        ]);
    }

    /**
     * Create an invoice with a generated number, safely.
     *
     * Numbering and insert happen inside one transaction (the row lock
     * otherwise releases before the insert). If two requests race on the
     * same number, the unique index rejects one and we retry once.
     *
     * @param  array<string, mixed>  $data
     */
    public static function createWithNumber(array $data): self
    {
        $year = now()->format('Y');

        return DB::transaction(function () use ($data, $year) {
            $id = DB::table('invoices')
                ->where('invoice_number', 'like', "INV-{$year}-%")
                ->lockForUpdate()
                ->max('id') ?? 0;

            $data['invoice_number'] = sprintf('INV-%s-%04d', $year, $id + 1);

            try {
                return self::create($data);
            } catch (QueryException $e) {
                // Collision on invoice_number (unique index) — recompute once.
                if (str_contains($e->getMessage(), 'invoice_number')) {
                    $id = DB::table('invoices')
                        ->where('invoice_number', 'like', "INV-{$year}-%")
                        ->lockForUpdate()
                        ->max('id') ?? 0;
                    $data['invoice_number'] = sprintf('INV-%s-%04d', $year, $id + 1);

                    return self::create($data);
                }

                throw $e;
            }
        });
    }
}
