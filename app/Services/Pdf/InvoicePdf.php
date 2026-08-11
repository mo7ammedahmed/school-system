<?php

namespace App\Services\Pdf;

use App\Models\Invoice;
use Mpdf\Output\Destination;

/**
 * A single branded invoice as a portrait PDF.
 *
 * Renders the same document data the in-app invoice page shows — school
 * identity + contact details, student/guardian billing block, plan and
 * semester, the tuition line item, totals with balance and the payment trace
 * — through the shared mPDF engine, so Arabic school, student and plan names
 * shape correctly instead of degrading to '?'.
 *
 * html() is public so the document's content can be asserted in tests without
 * depending on PDF-internal glyph encoding.
 */
class InvoicePdf extends PdfEngine
{
    private Invoice $invoice;

    /**
     * @param  array{name: string, tagline: string, phone: string, email: string, address: string}  $school
     */
    public function __construct(Invoice $invoice, array $school)
    {
        $this->invoice = $invoice;
        $this->school = $school;
    }

    /**
     * The invoice as HTML — the source of truth for content tests.
     */
    public function html(): string
    {
        $invoice = $this->invoice;
        $student = $invoice->student;
        $guardian = $student?->guardian;
        $plan = $invoice->feePlan;
        $semester = $invoice->semester;

        $schoolName = $this->school['name'] !== '' ? $this->school['name'] : 'School';

        // Billed-to block.
        $billed = [];
        if ($student) {
            $billed[] = $student->first_name.' '.$student->last_name;
            $billed[] = 'Student № '.$student->student_number;
        }
        if ($guardian) {
            $billed[] = trim($guardian->first_name.' '.$guardian->last_name);
        }
        if ($guardian?->phone) {
            $billed[] = $guardian->phone;
        }
        if ($student?->guardian_phone) {
            $billed[] = $student->guardian_phone;
        }
        if ($guardian?->email) {
            $billed[] = $guardian->email;
        }
        if ($student?->address) {
            $billed[] = $student->address;
        }

        $billedHtml = implode('<br>', array_map(fn ($line) => $this->esc($line), $billed));

        // School contact lines (only when set).
        $contacts = array_values(array_filter([
            $this->school['phone'],
            $this->school['email'],
            $this->school['address'],
        ]));
        $contactHtml = $contacts !== []
            ? '<div class="contacts">'.implode('<br>', array_map(fn ($c) => $this->esc($c), $contacts)).'</div>'
            : '';

        // Invoice meta rows.
        $info = '<tr><td class="k">Billed to</td><td class="v">'.$billedHtml.'</td></tr>';
        $infoRows = [
            ['Invoice №', $invoice->invoice_number],
            ['Status', ucfirst((string) $invoice->status)],
            ['Issued', $invoice->created_at?->format('Y-m-d') ?? '—'],
            ['Due date', $invoice->due_date?->format('Y-m-d') ?? '—'],
            ['Plan', $plan?->name ?? '—'],
            ['Semester', $semester?->name ?? '—'],
            ['Paid', $invoice->paid_at?->format('Y-m-d') ?? '—'],
            ['Method', $this->methodLabel((string) ($invoice->payment_method ?? ''))],
        ];
        foreach ($infoRows as [$label, $value]) {
            $info .= '<tr><td class="k">'.$this->esc($label).'</td>'
                .'<td class="v">'.$this->esc((string) $value).'</td></tr>';
        }

        // Line item — mirrors the on-screen document.
        $description = 'Tuition Fee — '.($plan?->name ?? 'School Fees')
            .($semester ? ' · '.$semester->name : '');
        $notes = $invoice->notes
            ? '<div class="notes">'.$this->esc($invoice->notes).'</div>'
            : '';

        $amount = number_format((float) $invoice->amount, 2);
        $isPaid = $invoice->status === Invoice::STATUS_PAID;
        $balance = $isPaid
            ? '0.00'
            : ($invoice->status === Invoice::STATUS_VOID ? '—' : $amount);

        $totals = '<tr><td class="label">Amount</td><td class="num">'.$amount.' SAR</td></tr>'
            .'<tr><td class="label">Paid</td><td class="num">'.($isPaid ? $amount.' SAR' : '—').'</td></tr>'
            .'<tr class="grand"><td class="label">Balance</td><td class="num">'.$balance.' SAR</td></tr>';

        $generated = 'Generated on '.now()->format('Y-m-d').' · '.$schoolName.' · School Management System';

        $template = <<<'HTML'
        <!DOCTYPE html>
        <html lang="en">
        <head>
        <meta charset="utf-8">
        <style>
            body { font-family: dejavusans, sans-serif; font-size: 9.5pt; color: #1a1a1a; }
            .school { text-align: center; font-size: 16pt; font-weight: bold; margin: 0; }
            .tagline { text-align: center; font-size: 9pt; color: #555; margin: 1pt 0; }
            .contacts { text-align: center; font-size: 8.5pt; color: #666; margin: 2pt 0 8pt; }
            .doctitle { text-align: center; font-size: 13pt; color: #333; margin: 8pt 0 2pt; }
            .meta { text-align: center; font-size: 9.5pt; font-weight: bold; margin: 0 0 10pt; }
            table.info { width: 100%; border-collapse: collapse; margin-bottom: 10pt; }
            .info td { padding: 3pt 6pt; font-size: 9pt; }
            .info td.k { width: 22%; font-weight: bold; color: #444; background: #f0f0f0; border: 1px solid #c9c9c9; }
            .info td.v { border: 1px solid #c9c9c9; }
            table.items { width: 100%; border-collapse: collapse; }
            .items th { background: #e9e9e9; border: 1px solid #9a9a9a; padding: 4pt 6pt; text-align: left; font-size: 8.5pt; }
            .items td { border: 1px solid #9a9a9a; padding: 5pt 6pt; font-size: 9pt; vertical-align: top; }
            td.num { text-align: right; font-weight: bold; white-space: nowrap; }
            .notes { margin-top: 3pt; font-size: 8pt; color: #666; font-style: italic; }
            table.totals { width: 42%; border-collapse: collapse; margin-left: auto; margin-top: 10pt; }
            .totals td { padding: 4pt 6pt; font-size: 9.5pt; }
            .totals td.label { color: #444; }
            .totals tr.grand td { border-top: 1.5pt solid #555; font-weight: bold; font-size: 11pt; }
            .thanks { margin-top: 18pt; text-align: center; font-weight: bold; font-size: 10pt; }
            .generated { margin-top: 4pt; text-align: center; font-size: 8pt; color: #888; }
        </style>
        </head>
        <body>
            <div class="school">{SCHOOL}</div>
            <div class="tagline">{TAGLINE}</div>
            {CONTACTS}
            <div class="doctitle">INVOICE</div>
            <div class="meta">{INVOICE_NO} · {STATUS}</div>
            <table class="info">{INFO}</table>
            <table class="items">
                <thead><tr><th>Description</th><th style="text-align:right">Amount</th></tr></thead>
                <tbody>
                    <tr><td>{DESCRIPTION}{NOTES}</td><td class="num">{AMOUNT} SAR</td></tr>
                </tbody>
            </table>
            <table class="totals">{TOTALS}</table>
            <div class="thanks">{THANKS}</div>
            <div class="generated">{GENERATED}</div>
        </body>
        </html>
        HTML;

        return strtr($template, [
            '{SCHOOL}' => $this->esc($schoolName),
            '{TAGLINE}' => $this->esc($this->school['tagline']),
            '{CONTACTS}' => $contactHtml,
            '{INVOICE_NO}' => $this->esc($invoice->invoice_number),
            '{STATUS}' => $this->esc(ucfirst((string) $invoice->status)),
            '{INFO}' => $info,
            '{DESCRIPTION}' => $this->esc($description),
            '{NOTES}' => $notes,
            '{AMOUNT}' => $amount,
            '{TOTALS}' => $totals,
            '{THANKS}' => $this->esc('Thank you for choosing '.$schoolName.'.'),
            '{GENERATED}' => $this->esc($generated),
        ]);
    }

    /**
     * Serialize the invoice to PDF bytes.
     */
    public function output(): string
    {
        $mpdf = $this->make('A4');

        $mpdf->SetTitle('Invoice '.$this->invoice->invoice_number);
        $mpdf->SetAuthor((string) config('app.name'));
        $mpdf->SetFooter('Generated by School Management System| |Page {PAGENO} of {nb}');

        $mpdf->WriteHTML($this->html());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    private function methodLabel(string $method): string
    {
        return match ($method) {
            'cash' => 'Cash',
            'bank_transfer' => 'Bank transfer',
            'manual' => 'Manual (office)',
            'stripe', 'card' => 'Card (online)',
            'paytabs' => 'PayTabs (online)',
            'moyasar' => 'Moyasar (online)',
            default => $method !== '' ? ucfirst($method) : '—',
        };
    }
}
