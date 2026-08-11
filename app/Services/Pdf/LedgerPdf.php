<?php

namespace App\Services\Pdf;

/**
 * Invoice-ledger PDF generator.
 *
 * Keeps the invoice-specific column layout while sharing the mPDF rendering
 * engine (and its Arabic/Unicode shaping) with the other report documents via
 * PdfDocument. The public contract (constructor + addRow/addNote/output) is
 * unchanged — callers never notice the swap.
 */
class LedgerPdf extends PdfDocument
{
    private const COL_NAMES = ['Invoice #', 'Student', 'Plan / Semester', 'Amount', 'Status', 'Due', 'Paid / Method'];

    /** Column indexes that are right-aligned (the amount column). */
    private const RIGHT_ALIGN = [3];

    public function __construct(string $title, string $subtitle, string $metaLine, string $totalsLine)
    {
        parent::__construct($title, $subtitle, $metaLine, $totalsLine, self::COL_NAMES, self::RIGHT_ALIGN);
    }
}
