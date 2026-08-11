<?php

namespace Tests\Unit;

use App\Services\Pdf\LedgerPdf;
use Tests\TestCase;

class LedgerPdfTest extends TestCase
{
    public function test_html_carries_arabic_unicode_and_cell_data(): void
    {
        $pdf = new LedgerPdf(
            'Invoice Ledger',
            'مدرسة النور — Generated 2026-08-05 16:30',
            'Status: All · Student: All students',
            'Total: 45,000.00 SAR · Paid: 20,000.00 SAR · Records: 2',
        );

        $pdf->addRow(['INV-0001', 'أحمد محمد', 'الرسوم السنوية — Annual Tuition', '4,500.00 SAR', 'PENDING', '2026-08-12', '—']);
        $pdf->addRow(['INV-0002', 'Sara Smith', 'Annual Tuition', '1,000.00 SAR', 'PAID', '2026-08-01', '2026-07-20 · stripe']);

        $html = $pdf->html();

        // Arabic survives the full pipeline as UTF-8 (no '?' degradation).
        $this->assertStringContainsString('مدرسة النور', $html);
        $this->assertStringContainsString('أحمد محمد', $html);
        $this->assertStringContainsString('الرسوم السنوية', $html);

        // Unicode punctuation and cell data make it through.
        $this->assertStringContainsString('—', $html);
        $this->assertStringContainsString('4,500.00 SAR', $html);
        $this->assertStringContainsString('INV-0002', $html);
        $this->assertStringContainsString('Status: All · Student: All students', $html);

        // No literal question marks anywhere in the document.
        $this->assertStringNotContainsString('?', $html);
    }

    public function test_cell_data_is_html_escaped(): void
    {
        $pdf = new LedgerPdf('Invoice Ledger', 'Subtitle', 'Meta', 'Totals');
        $pdf->addRow(['INV-1', 'A & B <script>alert(1)</script>', 'Plan', '1.00 SAR', 'PENDING', '2026-08-12', '—']);

        $html = $pdf->html();

        $this->assertStringContainsString('&amp;', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_output_is_a_valid_pdf(): void
    {
        $pdf = new LedgerPdf('Invoice Ledger', 'Subtitle', 'Meta', 'Totals');
        $pdf->addRow(['INV-0001', 'Sara', 'Plan', '1.00 SAR', 'PAID', '2026-08-01', 'stripe']);

        $binary = $pdf->output();

        $this->assertStringStartsWith('%PDF-', $binary);
        $this->assertStringEndsWith('%%EOF', $binary);
    }

    public function test_many_rows_span_multiple_pages(): void
    {
        $pdf = new LedgerPdf('Invoice Ledger', 'Subtitle', 'Meta', 'Totals');

        for ($i = 0; $i < 100; $i++) {
            $pdf->addRow([
                'INV-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'Sara Smith',
                'Annual Tuition',
                '1,000.00 SAR',
                'PENDING',
                '2026-08-12',
                '—',
            ]);
        }

        $binary = $pdf->output();

        preg_match('#/Type /Pages.*?/Count (\d+)#s', $binary, $matches);

        $this->assertNotEmpty($matches, 'The Pages object should be present in the PDF.');
        $this->assertGreaterThanOrEqual(2, (int) $matches[1]);
    }

    public function test_note_appears_in_html(): void
    {
        $pdf = new LedgerPdf('Invoice Ledger', 'Subtitle', 'Meta', 'Totals');
        $pdf->addNote('No invoices match the selected filters.');

        $this->assertStringContainsString('No invoices match the selected filters.', $pdf->html());
    }

    public function test_template_tokens_inside_cell_data_are_not_substituted(): void
    {
        $pdf = new LedgerPdf('Invoice Ledger', 'Subtitle', 'Meta', 'Totals');
        $pdf->addRow(['INV-1', 'Student {NOTE} {TITLE}', 'Plan', '1.00 SAR', 'PENDING', '2026-08-12', '—']);
        $pdf->addNote('The note text');

        $html = $pdf->html();

        // The cell's token must survive untouched (single-pass strtr)…
        $this->assertStringContainsString('Student {NOTE} {TITLE}', $html);
        $this->assertStringNotContainsString('Student The note text', $html);

        // …while the real note still renders.
        $this->assertStringContainsString('The note text', $html);
    }
}
