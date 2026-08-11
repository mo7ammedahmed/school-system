<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Services\Pdf\PdfDocument;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public const ATTENDANCE_STATUSES = ['present', 'absent', 'late', 'excused'];

    /**
     * Export center landing page: one card per export with its filters.
     */
    public function index(Request $request): InertiaResponse
    {
        $activeSemester = Semester::active();

        return Inertia::render('Exports/Index', [
            'classes' => SchoolClass::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'subjects' => Subject::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'semesters' => Semester::query()
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->get(['id', 'name']),
            'default_semester_id' => $activeSemester?->id,
            // The audit trail export lives behind the admin-only audit.view
            // permission, so the Export Center only offers it to admins.
            'can_view_audit' => $request->user()->can('audit.view'),
        ]);
    }

    // ---------- Attendance ----------

    /**
     * Attendance as CSV (Excel-friendly: UTF-8 BOM, quoted cells).
     */
    public function attendanceCsv(Request $request): StreamedResponse
    {
        $rows = $this->attendanceRows($request);

        return $this->csvResponse(
            'attendance-'.now()->format('Y-m-d').'.csv',
            ['Student #', 'Student', 'Class', 'Semester', 'Date', 'Status', 'Remark'],
            $rows,
        );
    }

    /**
     * Attendance as PDF (one row per record, honors the same filters).
     */
    public function attendancePdf(Request $request): HttpResponse
    {
        $rows = $this->attendanceRows($request);

        $schoolName = (string) (Setting::get('school_name') ?? 'School');
        $label = $this->filterLabel($request);

        $pdf = new PdfDocument(
            'Attendance Register',
            $schoolName.' — Generated '.now()->format('Y-m-d H:i'),
            $label,
            'Records: '.$rows->count()
                .' · Present: '.$rows->where('status', 'present')->count()
                .' · Late: '.$rows->where('status', 'late')->count()
                .' · Excused: '.$rows->where('status', 'excused')->count()
                .' · Absent: '.$rows->where('status', 'absent')->count(),
            ['Student #', 'Student', 'Class', 'Semester', 'Date', 'Status', 'Remark'],
            [],
        );

        foreach ($rows as $row) {
            $pdf->addRow([
                $row['student_number'],
                $row['student'],
                $row['class'],
                $row['semester'],
                $row['date'],
                strtoupper($row['status']),
                $row['remark'],
            ]);
        }

        if ($rows->isEmpty()) {
            $pdf->addNote('No attendance records match the selected filters.');
        }

        return $this->pdfResponse($pdf, 'attendance-'.now()->format('Y-m-d').'.pdf', $rows->count());
    }

    /**
     * @return Collection<int, array{student_number: string, student: string, class: string, semester: string, date: string, status: string, remark: string}>
     */
    private function attendanceRows(Request $request): Collection
    {
        $from = $this->nullableDate($request, 'from');
        $to = $this->nullableDate($request, 'to');

        $query = Attendance::query()
            ->with('student:id,first_name,last_name,student_number', 'schoolClass:id,name', 'semester:id,name')
            ->when($request->filled('school_class_id'), fn (Builder $q) => $q->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('semester_id'), fn (Builder $q) => $q->where('semester_id', $request->integer('semester_id')))
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->when($from !== null, fn (Builder $q) => $q->whereDate('attendance_date', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->whereDate('attendance_date', '<=', $to))
            ->orderByDesc('attendance_date')
            ->orderBy('student_id');

        return $query->get()->map(fn (Attendance $a) => [
            'student_number' => $a->student?->student_number ?? '—',
            'student' => trim(($a->student?->first_name ?? '').' '.($a->student?->last_name ?? '')),
            'class' => $a->schoolClass?->name ?? '—',
            'semester' => $a->semester?->name ?? '—',
            'date' => $a->attendance_date->toDateString(),
            'status' => $a->status,
            'remark' => $a->remark ?? '',
        ])->values();
    }

    // ---------- Grades ----------

    /**
     * Grades as CSV.
     */
    public function gradesCsv(Request $request): StreamedResponse
    {
        $rows = $this->gradeRows($request);

        return $this->csvResponse(
            'grades-'.now()->format('Y-m-d').'.csv',
            ['Student #', 'Student', 'Class', 'Subject', 'Semester', 'Type', 'Title', 'Score', 'Max', 'Percent', 'Date'],
            $rows,
        );
    }

    /**
     * Grades as PDF.
     */
    public function gradesPdf(Request $request): HttpResponse
    {
        $rows = $this->gradeRows($request);

        $schoolName = (string) (Setting::get('school_name') ?? 'School');
        $label = $this->filterLabel($request);

        $percentages = $rows->map(fn ($r) => (float) $r['percent']);
        $average = $percentages->isNotEmpty() ? round($percentages->avg(), 1) : 0.0;

        $pdf = new PdfDocument(
            'Grades Register',
            $schoolName.' — Generated '.now()->format('Y-m-d H:i'),
            $label,
            'Records: '.$rows->count().' · Average: '.$average.'%',
            ['Student #', 'Student', 'Class', 'Subject', 'Semester', 'Type', 'Title', 'Score', 'Max', 'Percent', 'Date'],
            [7, 8, 9],
        );

        foreach ($rows as $row) {
            $pdf->addRow([
                $row['student_number'],
                $row['student'],
                $row['class'],
                $row['subject'],
                $row['semester'],
                strtoupper($row['type']),
                $row['title'],
                $row['score'],
                $row['max'],
                $row['percent'].'%',
                $row['date'],
            ]);
        }

        if ($rows->isEmpty()) {
            $pdf->addNote('No grade records match the selected filters.');
        }

        return $this->pdfResponse($pdf, 'grades-'.now()->format('Y-m-d').'.pdf', $rows->count());
    }

    /**
     * @return Collection<int, array{student_number: string, student: string, class: string, subject: string, semester: string, type: string, title: string, score: string, max: string, percent: string, date: string}>
     */
    private function gradeRows(Request $request): Collection
    {
        $query = Grade::query()
            ->with(
                'student:id,first_name,last_name,student_number',
                'classSubject.schoolClass:id,name',
                'classSubject.subject:id,name',
                'semester:id,name',
            )
            ->when($request->filled('school_class_id'), function (Builder $q) use ($request) {
                $q->whereHas('classSubject', fn (Builder $cs) => $cs->where('school_class_id', $request->integer('school_class_id')));
            })
            ->when($request->filled('subject_id'), function (Builder $q) use ($request) {
                $q->whereHas('classSubject', fn (Builder $cs) => $cs->where('subject_id', $request->integer('subject_id')));
            })
            ->when($request->filled('semester_id'), fn (Builder $q) => $q->where('semester_id', $request->integer('semester_id')))
            ->orderBy('student_id')
            ->orderByDesc('id');

        return $query->get()->map(fn (Grade $g) => [
            'student_number' => $g->student?->student_number ?? '—',
            'student' => trim(($g->student?->first_name ?? '').' '.($g->student?->last_name ?? '')),
            'class' => $g->classSubject?->schoolClass?->name ?? '—',
            'subject' => $g->classSubject?->subject?->name ?? '—',
            'semester' => $g->semester?->name ?? '—',
            'type' => $g->grade_type,
            'title' => $g->title ?? '',
            'score' => number_format((float) $g->score, 2),
            'max' => number_format((float) $g->max_score, 2),
            'percent' => number_format($g->percentage(), 1),
            'date' => $g->graded_at?->toDateString() ?? '—',
        ])->values();
    }

    // ---------- shared helpers ----------

    /**
     * @param  list<string>  $headers
     * @param  Collection<int, array<int, string>>  $rows
     */
    private function csvResponse(string $filename, array $headers, Collection $rows): StreamedResponse
    {
        return Response::streamDownload(function () use ($headers, $rows) {
            $stream = fopen('php://output', 'w');

            // BOM so Excel opens the Arabic names correctly.
            fwrite($stream, "\xEF\xBB\xBF");

            fputcsv($stream, $headers);
            foreach ($rows as $row) {
                fputcsv($stream, array_values($row));
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Export-Records' => (string) $rows->count(),
        ]);
    }

    private function pdfResponse(PdfDocument $pdf, string $filename, int $count): HttpResponse
    {
        $binary = $pdf->output();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            // Inline: the browser's PDF viewer shows the document in a new
            // tab instead of forcing a save — the reader can still save it.
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Export-Records' => (string) $count,
        ])->header('Content-Length', (string) strlen($binary));
    }

    private function filterLabel(Request $request): string
    {
        $parts = [];

        if ($request->filled('school_class_id')) {
            $parts[] = 'Class: '.($this->classLabel($request->integer('school_class_id')));
        }
        if ($request->filled('subject_id')) {
            $parts[] = 'Subject: '.($this->subjectLabel($request->integer('subject_id')));
        }
        if ($request->filled('semester_id')) {
            $parts[] = 'Semester: '.($this->semesterLabel($request->integer('semester_id')));
        }
        if ($request->filled('status')) {
            $parts[] = 'Status: '.ucfirst($request->string('status'));
        }
        if ($request->filled('from') || $request->filled('to')) {
            // A malformed date parses to null — skip it rather than crash.
            $from = $this->nullableDate($request, 'from');
            $to = $this->nullableDate($request, 'to');
            $parts[] = trim(($from ? 'From '.$from->toDateString() : '')
                .' '.($to ? 'To '.$to->toDateString() : ''));
        }

        return $parts !== [] ? implode(' · ', $parts) : 'All records';
    }

    private function classLabel(int $id): string
    {
        return SchoolClass::find($id)?->name ?? 'Unknown';
    }

    private function subjectLabel(int $id): string
    {
        return Subject::find($id)?->name ?? 'Unknown';
    }

    private function semesterLabel(int $id): string
    {
        return Semester::find($id)?->name ?? 'Unknown';
    }

    /**
     * Parse a query-string date, tolerating garbage (returns null instead of
     * throwing so a malformed filter can never 500 the export).
     */
    private function nullableDate(Request $request, string $key): ?CarbonInterface
    {
        if (! $request->filled($key)) {
            return null;
        }

        try {
            return $request->date($key);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
