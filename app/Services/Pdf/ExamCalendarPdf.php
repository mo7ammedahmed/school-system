<?php

namespace App\Services\Pdf;

/**
 * Exams-calendar PDF generator.
 *
 * One row per exam for the selected class + semester, sharing the mPDF
 * rendering engine (and its Arabic/Unicode shaping) with the ledger and other
 * reports via PdfDocument.
 */
class ExamCalendarPdf extends PdfDocument
{
    private const COL_NAMES = ['Date', 'Time', 'Subject', 'Type', 'Room', 'Teacher', 'Status'];

    /** No numeric columns — every cell is left-aligned text. */
    private const RIGHT_ALIGN = [];

    public function __construct(string $title, string $subtitle, string $metaLine, string $totalsLine)
    {
        parent::__construct($title, $subtitle, $metaLine, $totalsLine, self::COL_NAMES, self::RIGHT_ALIGN);
    }
}
