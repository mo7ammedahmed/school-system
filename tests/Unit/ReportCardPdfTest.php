<?php

namespace Tests\Unit;

use App\Services\Pdf\ReportCardPdf;
use Tests\TestCase;

class ReportCardPdfTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function card(): array
    {
        return [
            'student' => ['id' => 1, 'full_name' => 'أحمد محمد', 'student_number' => 'S-1001'],
            'semester' => ['id' => 1, 'name' => 'First Semester'],
            'school_class_name' => 'Grade 5-A',
            'subjects' => [
                [
                    'class_subject_id' => 1,
                    'subject_name' => 'علوم — Science',
                    'subject_code' => 'SCI',
                    'teacher_name' => 'Demo Teacher',
                    'grades' => [
                        ['id' => 1, 'grade_type' => 'quiz', 'title' => 'Cells', 'score' => '40.00', 'max_score' => '50.00', 'percentage' => 80.0, 'graded_at' => '2026-01-10'],
                        ['id' => 2, 'grade_type' => 'final', 'title' => null, 'score' => '95.00', 'max_score' => '100.00', 'percentage' => 95.0, 'graded_at' => '2026-01-15'],
                    ],
                    'average_percent' => 87.5,
                ],
            ],
            'overall_average' => 87.5,
            'letter_grade' => 'B',
            'attendance' => ['present' => 3, 'late' => 1, 'excused' => 0, 'absent' => 1, 'total_days' => 5, 'attendance_rate' => 80.0],
        ];
    }

    public function test_html_carries_arabic_and_card_data(): void
    {
        $pdf = new ReportCardPdf($this->card(), 'مدرسة النور', 'First Semester');

        $html = $pdf->html();

        // Arabic survives the full pipeline as UTF-8 (no '?' degradation).
        $this->assertStringContainsString('مدرسة النور', $html);
        $this->assertStringContainsString('أحمد محمد', $html);
        $this->assertStringContainsString('علوم', $html);

        // Student block, grades, averages and letter grade all render.
        $this->assertStringContainsString('S-1001', $html);
        $this->assertStringContainsString('Grade 5-A', $html);
        $this->assertStringContainsString('40.00 / 50.00 (80%)', $html);
        $this->assertStringContainsString('87.5%', $html);
        $this->assertStringContainsString('Overall Average: 87.5%', $html);
        $this->assertStringContainsString('Grade: B', $html);
        $this->assertStringContainsString('Attendance Summary', $html);
        $this->assertStringContainsString('Rate 80%', $html);

        $this->assertStringNotContainsString('?', $html);
    }

    public function test_card_data_is_html_escaped(): void
    {
        $card = $this->card();
        $card['subjects'][0]['subject_name'] = 'Science <script>alert(1)</script>';
        $card['subjects'][0]['grades'][0]['title'] = 'A & B';

        $html = (new ReportCardPdf($card, 'School'))->html();

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('A &amp; B', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_empty_card_renders_a_note(): void
    {
        $card = $this->card();
        $card['subjects'] = [];
        $card['overall_average'] = 0.0;
        $card['letter_grade'] = '—';

        $html = (new ReportCardPdf($card, 'School'))->html();

        $this->assertStringContainsString('No grades have been entered for this semester yet.', $html);
    }

    public function test_template_tokens_inside_card_data_are_not_substituted(): void
    {
        $card = $this->card();
        $card['subjects'][0]['subject_name'] = 'Subject {SCHOOL} {LETTER}';

        $html = (new ReportCardPdf($card, 'School'))->html();

        // Single-pass strtr leaves the subject's own token untouched.
        $this->assertStringContainsString('Subject {SCHOOL} {LETTER}', $html);
    }

    public function test_output_is_a_valid_pdf(): void
    {
        $binary = (new ReportCardPdf($this->card(), 'مدرسة النور', 'First Semester'))->output();

        $this->assertStringStartsWith('%PDF-', $binary);
        $this->assertStringEndsWith('%%EOF', $binary);
    }
}
