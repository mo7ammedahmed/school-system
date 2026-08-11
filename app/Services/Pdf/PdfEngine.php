<?php

namespace App\Services\Pdf;

use Mpdf\Mpdf;

/**
 * Shared mPDF plumbing for every generated document.
 *
 * Centralises the engine configuration (UTF-8 mode, bundled DejaVu Sans with
 * OTL shaping so Arabic and other complex scripts render instead of degrading
 * to '?', and the cache temp dir) plus HTML escaping, so the columnar
 * ledger/sheet documents and bespoke layouts like the report card all use
 * exactly the same engine.
 */
abstract class PdfEngine
{
    /**
     * A configured mPDF instance. Formats are mPDF tokens ('A4', 'A4-L', ...).
     */
    protected function make(string $format = 'A4-L'): Mpdf
    {
        $tempDir = storage_path('framework/cache/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'default_font' => 'dejavusans',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 14,
            'tempDir' => $tempDir,
        ]);
    }

    protected function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
