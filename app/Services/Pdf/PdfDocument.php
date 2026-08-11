<?php

namespace App\Services\Pdf;

use Mpdf\Output\Destination;

/**
 * Generic mPDF-backed table document.
 *
 * Renders an HTML table through mPDF's engine. mPDF shapes Arabic and other
 * complex scripts (joining forms, bidi reordering) via its OTL support using
 * the bundled DejaVu Sans font — so Arabic, Cyrillic and full Unicode
 * punctuation render correctly instead of degrading to '?'.
 *
 * Column names and right-aligned column indexes are supplied per document,
 * which lets the invoice ledger, attendance sheet and grades sheet share one
 * engine while keeping their own layouts.
 *
 * html() is public so a document's content can be asserted in tests without
 * depending on PDF-internal glyph encoding.
 */
class PdfDocument extends PdfEngine
{
    /** @var list<string> */
    private array $columns;

    /** @var list<int> */
    private array $rightAlign;

    private string $title;

    private string $subtitle;

    private string $metaLine;

    private string $totalsLine;

    /** @var list<array<int, string>> */
    private array $rows = [];

    private ?string $note = null;

    /**
     * @param  list<string>  $columns  Column names, in render order.
     * @param  list<int>  $rightAlign  Indexes of numeric columns (right-aligned).
     */
    public function __construct(
        string $title,
        string $subtitle,
        string $metaLine,
        string $totalsLine,
        array $columns,
        array $rightAlign = []
    ) {
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->metaLine = $metaLine;
        $this->totalsLine = $totalsLine;
        $this->columns = array_values($columns);
        $this->rightAlign = array_map(fn ($index) => (int) $index, $rightAlign);
    }

    /**
     * Append one row. Cells must be in the constructor's columns order.
     *
     * @param  array<int, string>  $cells
     */
    public function addRow(array $cells): void
    {
        $this->rows[] = array_values($cells);
    }

    /**
     * Draw a note line (used when the document is empty).
     */
    public function addNote(string $text): void
    {
        $this->note = $text;
    }

    /**
     * The document as HTML — the source of truth for content tests. All cell
     * data is HTML-escaped.
     */
    public function html(): string
    {
        $title = $this->esc($this->title);
        $subtitle = $this->esc($this->subtitle);
        $meta = $this->esc($this->metaLine);
        $totals = $this->esc($this->totalsLine);

        $head = '';
        foreach ($this->columns as $name) {
            $head .= '<th>'.$this->esc($name).'</th>';
        }

        $body = '';
        foreach ($this->rows as $i => $cells) {
            $alt = $i % 2 === 1 ? ' class="alt"' : '';
            $tds = '';
            foreach ($this->columns as $col => $_) {
                $align = in_array($col, $this->rightAlign, true) ? ' class="num"' : '';
                $tds .= '<td'.$align.'>'.$this->esc((string) ($cells[$col] ?? '')).'</td>';
            }
            $body .= '<tr'.$alt.'>'.$tds.'</tr>';
        }

        $note = $this->note !== null
            ? '<p class="note">'.$this->esc($this->note).'</p>'
            : '';

        $template = <<<'HTML'
        <!DOCTYPE html>
        <html lang="en">
        <head>
        <meta charset="utf-8">
        <style>
            body { font-family: dejavusans, sans-serif; font-size: 9pt; color: #1a1a1a; }
            .title { font-size: 16pt; font-weight: bold; margin: 0 0 2pt; }
            .subtitle, .meta { font-size: 9pt; color: #444; margin: 0 0 2pt; }
            .totals { font-size: 9pt; font-weight: bold; color: #222; margin: 4pt 0 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 8pt; }
            th { background: #e9e9e9; border: 1px solid #9a9a9a; padding: 4pt 6pt; text-align: left; font-size: 8.5pt; }
            td { border: 1px solid #9a9a9a; padding: 4pt 6pt; font-size: 8.5pt; vertical-align: top; }
            tr.alt td { background: #f4f4f4; }
            td.num { text-align: right; white-space: nowrap; }
            .note { margin-top: 10pt; color: #666; font-style: italic; }
        </style>
        </head>
        <body>
            <div class="title">{TITLE}</div>
            <div class="subtitle">{SUBTITLE}</div>
            <div class="meta">{META}</div>
            <div class="totals">{TOTALS}</div>
            <table>
                <thead><tr>{HEAD}</tr></thead>
                <tbody>{BODY}</tbody>
            </table>
            {NOTE}
        </body>
        </html>
        HTML;

        // strtr replaces all tokens in a single pass, so a token that happens
        // to appear inside an inserted value (e.g. a plan named "{NOTE}") is
        // never substituted — unlike sequential str_replace.
        return strtr($template, [
            '{TITLE}' => $title,
            '{SUBTITLE}' => $subtitle,
            '{META}' => $meta,
            '{TOTALS}' => $totals,
            '{HEAD}' => $head,
            '{BODY}' => $body,
            '{NOTE}' => $note,
        ]);
    }

    /**
     * Serialize the assembled document to PDF bytes.
     */
    public function output(): string
    {
        $mpdf = $this->make();

        $mpdf->SetTitle($this->title);
        $mpdf->SetAuthor((string) config('app.name'));
        $mpdf->SetFooter('Generated by School Management System| |Page {PAGENO} of {nb}');

        $mpdf->WriteHTML($this->html());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
