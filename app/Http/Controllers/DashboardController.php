<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use App\Models\WebhookDelivery;
use App\Support\Hijri;
use App\Support\Privacy;
use App\Support\ResolvesVisibleStudents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    use ResolvesVisibleStudents;

    /**
     * Role-aware dashboard — stat cards, one chart, and recent announcements.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $role = (string) ($user->roles()->first()?->name ?? 'user');
        $semester = Semester::active();

        $payload = [
            'role' => $role,
            'semester_name' => $semester?->name,
            'announcements' => $this->announcements($user),
            // Umm al-Qura date alongside the Gregorian header date.
            'hijri_today' => Hijri::format(today()),
        ];

        $payload = match ($role) {
            'teacher' => [...$payload, ...$this->teacherStats($user, $semester)],
            'student', 'parent' => [...$payload, ...$this->studentStats($semester)],
            'accountant' => [...$payload, ...$this->financeStats()],
            default => [...$payload, ...$this->adminStats($semester)],
        };

        return Inertia::render('Dashboard', $payload);
    }

    /**
     * @return list<array{id: int, title: string, body: string, audience: string, published_at: ?string, author: ?string}>
     */
    private function announcements(mixed $user): array
    {
        $audience = match ((string) ($user->roles()->first()?->name ?? '')) {
            'teacher' => 'teachers',
            'student' => 'students',
            'parent' => 'parents',
            default => 'all',
        };

        return Announcement::query()
            ->published()
            ->forAudience($audience)
            ->with('author:id,name')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'body' => $a->body,
                'audience' => $a->audience,
                'published_at' => $a->published_at?->toDateTimeString(),
                'author' => $a->author?->name,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function adminStats(?Semester $semester): array
    {
        $finance = $this->financeSummary();

        return [
            'academic' => $this->academicSnapshot(),
            'stats' => [
                ['label' => 'Students', 'value' => Student::where('status', 'active')->count(), 'tone' => 'indigo'],
                ['label' => 'Teachers', 'value' => Teacher::count(), 'tone' => 'emerald'],
                ['label' => 'Classes', 'value' => SchoolClass::count(), 'tone' => 'amber'],
                ['label' => 'Enrollments', 'value' => Enrollment::where('status', 'active')->count(), 'tone' => 'sky'],
                ['label' => 'Invoiced', 'value' => number_format($finance['invoiced'], 0).' SAR', 'tone' => 'indigo'],
                ['label' => 'Collected', 'value' => number_format($finance['collected'], 0).' SAR', 'tone' => 'emerald'],
                ['label' => 'Outstanding', 'value' => number_format($finance['outstanding'], 0).' SAR', 'tone' => 'amber'],
                ['label' => 'Collection rate', 'value' => ($finance['invoiced'] > 0 ? round($finance['collected'] / $finance['invoiced'] * 100, 1) : 0).'%', 'tone' => 'sky'],
                ['label' => 'New leads', 'value' => Lead::where('status', 'new')->count(), 'tone' => 'rose'],
                ['label' => 'Attendance rate', 'value' => $this->attendanceRate($semester).'%', 'tone' => 'teal'],
            ],
            'bars' => [
                ...$this->invoiceStatusBars(),
                'class_sizes' => SchoolClass::query()
                    ->withCount(['enrollments as size' => fn (Builder $q) => $q->where('status', 'active')])
                    ->orderByDesc('size')
                    ->limit(8)
                    ->get()
                    ->map(fn (SchoolClass $c) => [
                        'label' => $c->name,
                        'value' => $c->size,
                    ])
                    ->all(),
            ],
            'finance' => [
                'overdue' => number_format($finance['overdue'], 0).' SAR',
                'overdue_amount' => $finance['overdue'],
            ],
            // PDPL compliance tracker — how many national IDs the school holds
            // and whether collection is on. Shown to the admin as a banner.
            'pdpl' => [
                'collection_enabled' => Privacy::nationalIdCollectionEnabled(),
                ...Privacy::storedNationalIds(),
            ],
            // Design-system §8.2 two-column strip: recent audit activity and
            // payment webhook delivery health.
            'audit_events' => AuditLog::query()
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (AuditLog $log) => [
                    'user_name' => $log->user_name ?? 'System',
                    'event' => $log->event,
                    'description' => $log->description,
                    'created_at' => $log->created_at?->diffForHumans(),
                ])
                ->all(),
            'webhooks' => [
                'ok' => WebhookDelivery::where('status', 'ok')->count(),
                'failed' => WebhookDelivery::where('status', '!=', 'ok')->count(),
                'recent' => WebhookDelivery::query()
                    ->latest()
                    ->limit(6)
                    ->get()
                    ->map(fn (WebhookDelivery $delivery) => [
                        'provider' => $delivery->provider,
                        'status' => $delivery->status,
                        'invoice_number' => $delivery->invoice_number,
                        'created_at' => $delivery->created_at?->diffForHumans(),
                    ])
                    ->all(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function financeStats(): array
    {
        $finance = $this->financeSummary();

        return [
            'stats' => [
                ['label' => 'Invoiced', 'value' => number_format($finance['invoiced'], 0).' SAR', 'tone' => 'indigo'],
                ['label' => 'Collected', 'value' => number_format($finance['collected'], 0).' SAR', 'tone' => 'emerald'],
                ['label' => 'Outstanding', 'value' => number_format($finance['outstanding'], 0).' SAR', 'tone' => 'amber'],
                ['label' => 'Overdue', 'value' => number_format($finance['overdue'], 0).' SAR', 'tone' => 'rose'],
                ['label' => 'Collection rate', 'value' => ($finance['invoiced'] > 0 ? round($finance['collected'] / $finance['invoiced'] * 100, 1) : 0).'%', 'tone' => 'sky'],
            ],
            'bars' => $this->invoiceStatusBars(),
            'finance' => [
                'overdue' => number_format($finance['overdue'], 0).' SAR',
                'overdue_amount' => $finance['overdue'],
            ],
        ];
    }

    /**
     * One aggregate query supplies every finance KPI used by the dashboard.
     *
     * @return array{invoiced: float, collected: float, outstanding: float, overdue: float}
     */
    private function financeSummary(): array
    {
        $summary = Invoice::query()
            ->selectRaw(
                'COALESCE(SUM(amount), 0) as invoiced,
                 COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as collected,
                 COALESCE(SUM(CASE WHEN status IN (?, ?) THEN amount ELSE 0 END), 0) as outstanding,
                 COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as overdue',
                [
                    Invoice::STATUS_PAID,
                    Invoice::STATUS_PENDING,
                    Invoice::STATUS_OVERDUE,
                    Invoice::STATUS_OVERDUE,
                ],
            )
            ->firstOrFail();

        return [
            'invoiced' => (float) $summary->invoiced,
            'collected' => (float) $summary->collected,
            'outstanding' => (float) $summary->outstanding,
            'overdue' => (float) $summary->overdue,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function teacherStats(mixed $user, ?Semester $semester): array
    {
        $teacher = Teacher::where('user_id', $user->id)->first();
        $courseIds = $teacher ? ClassSubject::where('teacher_id', $teacher->id)->pluck('id') : collect();
        $classIds = $teacher ? ClassSubject::where('teacher_id', $teacher->id)->pluck('school_class_id')->unique() : collect();

        $quizIds = Quiz::whereIn('school_class_id', $classIds)->pluck('id');

        $myStudents = Enrollment::query()
            ->whereIn('school_class_id', $classIds)
            ->where('status', 'active')
            ->distinct()
            ->count('student_id');

        $today = Attendance::query()
            ->whereDate('attendance_date', today())
            ->whereIn('school_class_id', $classIds)
            ->get()
            ->countBy('status');

        $subjectAverages = Grade::query()
            ->whereIn('class_subject_id', $courseIds)
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->with('classSubject.subject:id,name', 'classSubject.schoolClass:id,name')
            ->get()
            ->groupBy('class_subject_id')
            ->map(function ($grades) {
                $first = $grades->first();
                $subject = $first?->classSubject?->subject?->name ?? '—';
                $class = $first?->classSubject?->schoolClass?->name;

                // A teacher can run the same subject in several classes, so
                // the class name keeps each bar distinct (and chart keys unique).
                return [
                    'label' => $class ? $subject.' · '.$class : $subject,
                    'value' => round($grades->avg(fn (Grade $g) => $g->percentage()), 1),
                ];
            })
            ->sortByDesc('value')
            ->values()
            ->all();

        $todayClasses = TimetableEntry::query()
            ->with('schoolClass:id,name', 'classSubject.subject:id,name')
            ->where('day_of_week', today()->dayOfWeek)
            ->whereIn('class_subject_id', $courseIds->all() ?: [0])
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->orderBy('period')
            ->get()
            ->map(fn (TimetableEntry $entry) => [
                'subject_name' => $entry->classSubject?->subject?->name ?? '—',
                'class_name' => $entry->schoolClass?->name ?? '—',
                'period' => $entry->period,
                'room' => $entry->room,
            ])
            ->all();

        return [
            'stats' => [
                ['label' => 'My classes', 'value' => $classIds->count(), 'tone' => 'indigo'],
                ['label' => 'My students', 'value' => $myStudents, 'tone' => 'emerald'],
                ['label' => 'My quizzes', 'value' => $quizIds->count(), 'tone' => 'amber'],
                ['label' => 'Awaiting grading', 'value' => QuizAttempt::whereIn('quiz_id', $quizIds)->where('status', 'submitted')->count(), 'tone' => 'rose'],
                ['label' => 'Attendance today', 'value' => $today->sum(), 'tone' => 'sky'],
            ],
            // Design-system §7.4 — the teacher's "today" strip: the live
            // timetable for today's day-of-week, scoped to this teacher.
            'today_classes' => $todayClasses,
            'bars' => [
                'subject_averages' => $subjectAverages,
                'attendance_today' => collect(['present', 'late', 'absent', 'excused'])
                    ->map(fn ($status) => [
                        'label' => ucfirst($status),
                        'value' => $today->get($status, 0),
                    ])
                    ->all(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function studentStats(?Semester $semester): array
    {
        $cards = $this->visibleStudents()
            ->map(function (Student $student) use ($semester) {
                $attendance = $this->attendanceFor($student, $semester);
                $class = $student->enrollments()->where('status', 'active')->latest('id')->first()?->schoolClass?->name;
                $classIds = $student->enrolledClassIds();

                return [
                    'student_name' => $student->full_name,
                    'student_number' => $student->student_number,
                    'class_name' => $class ?? '—',
                    'attendance_rate' => $attendance['attendance_rate'],
                    'present' => $attendance['present'],
                    'absent' => $attendance['absent'],
                    'average_percent' => $this->studentAverage($student->id, $semester),
                    'outstanding_amount' => (float) Invoice::where('student_id', $student->id)
                        ->whereIn('status', [Invoice::STATUS_PENDING, Invoice::STATUS_OVERDUE])
                        ->sum('amount'),
                    'quizzes_available' => Quiz::where('status', 'published')
                        ->whereIn('school_class_id', $classIds)
                        ->count(),
                    // Design-system §7.5 — upcoming exams, per child.
                    'upcoming_exams' => Exam::query()
                        ->with('classSubject.subject:id,name')
                        ->where('status', 'scheduled')
                        ->whereDate('exam_date', '>=', today())
                        ->whereIn('school_class_id', $classIds)
                        ->orderBy('exam_date')
                        ->orderBy('start_time')
                        ->limit(4)
                        ->get()
                        ->map(fn (Exam $exam) => [
                            'id' => $exam->id,
                            'title' => $exam->title,
                            'subject_name' => $exam->classSubject?->subject?->name ?? '—',
                            'exam_date' => $exam->exam_date?->toDateString(),
                            'start_time' => $exam->start_time,
                            'room' => $exam->room,
                        ])
                        ->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'cards' => $cards,
            'stats' => [],
        ];
    }

    // ---------- helpers ----------

    /**
     * The current academic year + active semester, plus everything that can
     * be switched to, so the admin dashboard can offer one-click shortcuts.
     *
     * @return array<string, mixed>
     */
    private function academicSnapshot(): array
    {
        $currentYear = AcademicYear::current();

        $semesters = Semester::query()
            ->with('academicYear:id,name')
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Semester $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'starts_at' => $s->starts_at?->toDateString(),
                'ends_at' => $s->ends_at?->toDateString(),
                'is_active' => $s->is_active,
                'year_name' => $s->academicYear?->name ?? '—',
            ])
            ->all();

        return [
            'current_year' => $currentYear ? [
                'id' => $currentYear->id,
                'name' => $currentYear->name,
                'start_date' => $currentYear->start_date?->toDateString(),
                'end_date' => $currentYear->end_date?->toDateString(),
            ] : null,
            'active_semester' => collect($semesters)->firstWhere('is_active') ?? null,
            'years' => AcademicYear::query()
                ->orderByDesc('start_date')
                ->get()
                ->map(fn (AcademicYear $y) => [
                    'id' => $y->id,
                    'name' => $y->name,
                    'start_date' => $y->start_date?->toDateString(),
                    'end_date' => $y->end_date?->toDateString(),
                    'is_current' => $y->is_current,
                ])
                ->all(),
            'semesters' => $semesters,
        ];
    }

    /**
     * @return array<string, list<array{label: string, value: float|int}>>
     */
    private function invoiceStatusBars(): array
    {
        $bars = Invoice::query()
            ->selectRaw('status, count(*) as count, sum(amount) as amount')
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => [
                'label' => ucfirst((string) $row->status),
                'value' => (int) $row->count,
            ])
            ->all();

        return ['invoice_statuses' => $bars];
    }

    private function attendanceRate(?Semester $semester): float
    {
        $records = Attendance::query()
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->get();

        $total = max($records->count(), 1);
        $attended = $records->whereIn('status', ['present', 'late', 'excused'])->count();

        return round($attended / $total * 100, 1);
    }

    /**
     * @return array{present: int, late: int, excused: int, absent: int, total_days: int, attendance_rate: float}
     */
    private function attendanceFor(Student $student, ?Semester $semester): array
    {
        $records = $student->attendances()
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->get();

        $total = max($records->count(), 1);
        $present = $records->where('status', 'present')->count();
        $late = $records->where('status', 'late')->count();
        $excused = $records->where('status', 'excused')->count();
        $absent = $records->where('status', 'absent')->count();

        return [
            'present' => $present,
            'late' => $late,
            'excused' => $excused,
            'absent' => $absent,
            'total_days' => $records->count(),
            'attendance_rate' => round((($present + $late + $excused) / $total) * 100, 1),
        ];
    }

    private function studentAverage(int $studentId, ?Semester $semester): ?float
    {
        $grades = Grade::query()
            ->where('student_id', $studentId)
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->get();

        if ($grades->isEmpty()) {
            return null;
        }

        return round($grades->avg(fn (Grade $g) => $g->percentage()), 1);
    }
}
