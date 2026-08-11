<?php

namespace App\Services\Pdf;

use Mpdf\Output\Destination;

/**
 * A styled, portrait report card rendered through mPDF.
 *
 * Unlike the columnar PdfDocument, a report card is a bespoke layout: school
 * header, student block, per-subject rows with their grade entries, overall
 * average + letter grade, attendance summary and signature lines. Arabic
 * school / subject / teacher names shape correctly through the shared
 * engine's OTL support.
 *
 * html() is public so a card's content can be asserted in tests without
 * depending on PDF-internal glyph encoding.
 */
class ReportCardPdf extends PdfEngine
{
    /** @var array<string, mixed> */
    private array $card;

    private string $schoolName;

    private string $semesterName;

    /**
     * @param  array<string, mixed>  $card  The shape GradeController::buildReportCard() produces.
     */
    public function __construct(array $card, string $schoolName, ?string $semesterName = null)
    {
        $this->card = $card;
        $this->schoolName = $schoolName !== '' ? $schoolName : 'School';
        $this->semesterName = $semesterName ?? '—';
    }

    /**
     * The card as HTML — the source of truth for content tests.
     */
    public function html(): string
    {
        $student = $this->card['student'];
        $overall = (float) $this->card['overall_average'];
        $letter = (string) ($this->card['letter_grade'] ?? '—');
        $attendance = $this->card['attendance'];

        $infoRows = [
            ['Student', $student['full_name']],
            ['Student #', $student['student_number']],
            ['Class', $this->card['school_class_name'] ?? '—'],
            ['Semester', $this->semesterName],
        ];

        $info = '';
        foreach ($infoRows as [$label, $value]) {
            $info .= '<tr><td class="k">'.$this->esc($label).'</td>'
                .'<td class="v">'.$this->esc((string) $value).'</td></tr>';
        }

        $rows = '';
        foreach ($this->card['subjects'] as $subject) {
            $entries = '';
            foreach ($subject['grades'] as $g) {
                $title = $g['title'] ? ' — '.$this->esc($g['title']) : '';
                $entries .= '<div class="entry">'
                    .'<span class="tag">'.$this->esc(ucfirst($g['grade_type'])).'</span>'
                    .$title
                    .'<span class="score">'.$this->esc((string) $g['score']).' / '.$this->esc((string) $g['max_score'])
                    .' ('.$this->esc((string) $g['percentage']).'%)</span>'
                    .'</div>';
            }
            if ($entries === '') {
                $entries = '<div class="entry muted">No entries</div>';
            }

            $code = $subject['subject_code'] ? ' <span class="code">'.$this->esc($subject['subject_code']).'</span>' : '';
            $rows .= '<tr>'
                .'<td class="subject">'.$this->esc($subject['subject_name']).$code.'</td>'
                .'<td>'.$this->esc($subject['teacher_name'] ?? '—').'</td>'
                .'<td>'.$entries.'</td>'
                .'<td class="num">'.$this->esc((string) $subject['average_percent']).'%</td>'
                .'</tr>';
        }

        $note = $rows === ''
            ? '<p class="note">No grades have been entered for this semester yet.</p>'
            : '';

        $attendanceLine = 'Present '.$attendance['present']
            .' · Late '.$attendance['late']
            .' · Excused '.$attendance['excused']
            .' · Absent '.$attendance['absent']
            .' — Rate '.$attendance['attendance_rate'].'%';

        $issued = now()->format('Y-m-d');

        $template = <<<'HTML'
        <!DOCTYPE html>
        <html lang="en">
        <head>
        <meta charset="utf-8">
        <style>
            body { font-family: dejavusans, sans-serif; font-size: 9.5pt; color: #1a1a1a; }
            .school { text-align: center; font-size: 15pt; font-weight: bold; margin: 0 0 2pt; }
            .doctitle { text-align: center; font-size: 12pt; color: #333; margin: 0 0 2pt; }
            .meta { text-align: center; font-size: 8.5pt; color: #555; margin: 0 0 10pt; }
            .info { width: 100%; border-collapse: collapse; margin-bottom: 10pt; }
            .info td { padding: 3pt 6pt; font-size: 9pt; }
            .info td.k { width: 30%; font-weight: bold; color: #444; background: #f0f0f0; border: 1px solid #c9c9c9; }
            .info td.v { border: 1px solid #c9c9c9; }
            table.subjects { width: 100%; border-collapse: collapse; }
            .subjects th { background: #e9e9e9; border: 1px solid #9a9a9a; padding: 4pt 6pt; text-align: left; font-size: 8.5pt; }
            .subjects td { border: 1px solid #9a9a9a; padding: 5pt 6pt; font-size: 8.5pt; vertical-align: top; }
            .subjects tr.alt td { background: #f7f7f7; }
            td.subject { font-weight: bold; }
            .code { color: #666; font-weight: normal; font-size: 7.5pt; }
            .entry { margin: 1pt 0; font-size: 8pt; }
            .entry .tag { font-weight: bold; color: #2c5282; }
            .entry .score { float: right; color: #333; }
            .entry.muted { color: #888; font-style: italic; }
            td.num { text-align: right; font-weight: bold; white-space: nowrap; }
            .overall { margin-top: 10pt; text-align: right; font-size: 11pt; font-weight: bold; }
            .overall .grade { color: #2b6cb0; }
            .attendance { margin-top: 8pt; padding: 6pt 8pt; background: #f0f4f8; border: 1px solid #c5d5e3; font-size: 9pt; }
            .attendance b { color: #2c5282; }
            .note { margin-top: 10pt; color: #666; font-style: italic; }
            .signatures { margin-top: 26pt; width: 100%; }
            .signatures td { width: 33%; font-size: 8.5pt; color: #444; }
            .signatures .line { border-top: 1px solid #777; margin-top: 22pt; padding-top: 2pt; }
        </style>
        </head>
        <body>
            <div class="school">{SCHOOL}</div>
            <div class="doctitle">Report Card</div>
            <div class="meta">Issued {ISSUED}</div>
            <table class="info">{INFO}</table>
            <table class="subjects">
                <thead><tr><th>Subject</th><th>Teacher</th><th>Entries</th><th>Average</th></tr></thead>
                <tbody>{ROWS}</tbody>
            </table>
            {NOTE}
            <div class="overall">Overall Average: {OVERALL}% <span class="grade">· Grade: {LETTER}</span></div>
            <div class="attendance"><b>Attendance Summary</b> — {ATTENDANCE}</div>
            <table class="signatures">
                <tr>
                    <td><div class="line">Class Teacher</div></td>
                    <td><div class="line">Principal</div></td>
                    <td><div class="line">Issued {ISSUED}</div></td>
                </tr>
            </table>
        </body>
        </html>
        HTML;

        return strtr($template, [
            '{SCHOOL}' => $this->esc($this->schoolName),
            '{ISSUED}' => $issued,
            '{INFO}' => $info,
            '{ROWS}' => $rows,
            '{NOTE}' => $note,
            '{OVERALL}' => number_format($overall, 1),
            '{LETTER}' => $this->esc($letter),
            '{ATTENDANCE}' => $this->esc($attendanceLine),
        ]);
    }

    /**
     * Serialize the card to PDF bytes.
     */
    public function output(): string
    {
        $mpdf = $this->make('A4');

        $mpdf->SetTitle('Report Card — '.$this->card['student']['full_name']);
        $mpdf->SetAuthor((string) config('app.name'));
        $mpdf->SetFooter('Generated by School Management System| |Page {PAGENO} of {nb}');

        $mpdf->WriteHTML($this->html());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }
}
