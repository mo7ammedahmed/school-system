<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Student;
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

/**
 * Browsable audit trail (admin only — audit.view permission).
 *
 * Read-only: the trail is written by the AuditObserver attached to the
 * student, invoice and grade models; nothing here mutates it. The index
 * filters (event, record type, search) also drive the CSV/PDF exports, so
 * what you see is what you download.
 */
class AuditLogController extends Controller
{
    /**
     * Filterable record types: route query value → model class.
     *
     * @var array<string, class-string>
     */
    private const TYPES = [
        'student' => Student::class,
        'invoice' => Invoice::class,
        'grade' => Grade::class,
    ];

    /**
     * Display a listing of audit log entries, newest first.
     */
    public function index(Request $request): InertiaResponse
    {
        $logs = $this->filteredQuery($request)
            ->with('user:id,name')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'filters' => $this->filters($request),
            'types' => collect(self::TYPES)->map(fn (string $class, string $value) => [
                'value' => $value,
                'label' => ucfirst($value).'s',
            ])->values(),
        ]);
    }

    /**
     * Download the filtered trail as CSV or PDF (same filters as the screen).
     */
    public function export(Request $request): StreamedResponse|HttpResponse
    {
        $format = (string) $request->query('format', 'csv');

        $logs = $this->filteredQuery($request)
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        return $format === 'pdf'
            ? $this->pdfExport($logs)
            : $this->csvExport($logs);
    }

    /**
     * The filtered trail, newest first (shared by the screen and exports).
     */
    private function filteredQuery(Request $request): Builder
    {
        $from = $this->nullableDate($request, 'from');
        $to = $this->nullableDate($request, 'to');

        return AuditLog::query()
            ->when($request->filled('event'), fn (Builder $query) => $query->where('event', $request->string('event')))
            ->when($request->filled('type'), function (Builder $query) use ($request) {
                $class = self::TYPES[(string) $request->string('type')] ?? null;

                if ($class) {
                    $query->where('auditable_type', $class);
                }
            })
            ->when($from !== null, fn (Builder $query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn (Builder $query) => $query->whereDate('created_at', '<=', $to))
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $search = '%'.$request->string('search').'%';

                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('description', 'like', $search)
                        ->orWhere('user_name', 'like', $search);
                });
            });
    }

    /**
     * @return array{event: string, type: string, search: string, from: string, to: string}
     */
    private function filters(Request $request): array
    {
        return [
            'event' => $request->string('event'),
            'type' => $request->string('type'),
            'search' => $request->string('search'),
            'from' => $request->string('from'),
            'to' => $request->string('to'),
        ];
    }

    /**
     * Parse a query-string date, tolerating garbage (returns null instead of
     * throwing so a malformed filter can never 500 the screen or an export).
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

    /**
     * @param  Collection<int, AuditLog>  $logs
     */
    private function csvExport(Collection $logs): StreamedResponse
    {
        $rows = $logs->map(fn (AuditLog $log) => [
            $log->created_at?->toDateTimeString() ?? '—',
            $log->user_name ?? 'System',
            $log->event,
            $log->description,
            $log->ip_address ?? '—',
            $this->jsonValue($log->old_values),
            $this->jsonValue($log->new_values),
        ]);

        return Response::streamDownload(function () use ($rows) {
            $stream = fopen('php://output', 'w');

            // BOM so Excel opens any Arabic copy correctly.
            fwrite($stream, "\xEF\xBB\xBF");

            fputcsv($stream, ['When', 'Who', 'Event', 'What changed', 'IP', 'Old values', 'New values']);
            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        }, 'audit-log-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Export-Records' => (string) $rows->count(),
        ]);
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     */
    private function pdfExport(Collection $logs): HttpResponse
    {
        $schoolName = (string) (Setting::get('school_name') ?? 'School');

        $pdf = new PdfDocument(
            'Audit Log',
            $schoolName.' — Generated '.now()->format('Y-m-d H:i'),
            'Newest first',
            'Entries: '.$logs->count(),
            ['When', 'Who', 'Event', 'What changed', 'Values', 'IP'],
            [],
        );

        foreach ($logs as $log) {
            $pdf->addRow([
                $log->created_at?->toDateTimeString() ?? '—',
                $log->user_name ?? 'System',
                strtoupper($log->event),
                $log->description,
                $this->valuesSummary($log),
                $log->ip_address ?? '—',
            ]);
        }

        if ($logs->isEmpty()) {
            $pdf->addNote('No audit entries match the selected filters.');
        }

        $binary = $pdf->output();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="audit-log-'.now()->format('Y-m-d').'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Export-Records' => (string) $logs->count(),
        ])->header('Content-Length', (string) strlen($binary));
    }

    /**
     * Old/new attribute maps as compact JSON for the CSV (the screen shows
     * them expanded; the export keeps them readable in a cell).
     *
     * @param  array<string, mixed>|null  $values
     */
    private function jsonValue(?array $values): string
    {
        return $values !== null && $values !== []
            ? json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—'
            : '—';
    }

    /**
     * One-line "key: value" summary of the changed attributes for the PDF —
     * the new values (old values for a deletion), truncated so long payloads
     * stay in one table cell.
     */
    private function valuesSummary(AuditLog $log): string
    {
        $values = $log->event === 'deleted' ? $log->old_values : $log->new_values;

        if ($values === null || $values === []) {
            return '—';
        }

        $summary = collect($values)
            ->map(fn ($value, string $key) => $key.': '.(is_scalar($value) ? (string) $value : json_encode($value)))
            ->implode(' · ');

        return mb_strlen($summary) > 160 ? mb_substr($summary, 0, 157).'…' : $summary;
    }
}
