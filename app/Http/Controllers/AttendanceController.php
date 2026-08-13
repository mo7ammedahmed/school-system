<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use App\Services\ParentAlerts;
use App\Support\Hijri;
use App\Support\ResolvesVisibleStudents;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    use ResolvesVisibleStudents;

    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    /**
     * Teacher's daily per-class mark screen.
     *
     * The teacher picks one of the classes they teach and a date; the roster
     * shows each enrolled student with their current status (or a default)
     * and a remark field.
     */
    public function index(Request $request): Response
    {
        $classes = $this->scopeClasses();

        $classId = $request->integer('school_class_id', $classes->first()['id'] ?? 0);
        $date = $request->date('date') ?? today();
        // 0 = whole-day register; 1…12 = a specific timetable period.
        $period = $request->integer('period', 0);

        $this->authorizeClass($classId);

        $roster = $this->roster($classId);
        // whereDate keeps the lookup driver-agnostic: the stored column
        // carries a time component on SQLite that a bare string compare would
        // miss.
        $existing = Attendance::query()
            ->where('school_class_id', $classId)
            ->whereDate('attendance_date', $date)
            ->where('period', $period)
            ->get()
            ->keyBy('student_id');

        return Inertia::render('Attendance/Index', [
            'classes' => $classes,
            'filters' => [
                'school_class_id' => (string) $classId,
                'date' => $date->toDateString(),
                'period' => (string) $period,
            ],
            // The class's timetable periods for the selected weekday — lets a
            // teacher mark per-period attendance without guessing slot numbers.
            'periods' => TimetableEntry::query()
                ->where('school_class_id', $classId)
                ->where('day_of_week', $date->dayOfWeek + 1)
                ->distinct()
                ->orderBy('period')
                ->pluck('period')
                ->map(fn ($value) => (int) $value)
                ->all(),
            'hijri_date' => Hijri::format($date),
            'roster' => $roster->map(fn (Student $student) => [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->full_name,
                'status' => $existing->get($student->id)?->status ?? 'present',
                'remark' => $existing->get($student->id)?->remark ?? '',
            ])->values(),
        ]);
    }

    /**
     * Bulk-save one day of attendance (upsert on the per-student unique key).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'date' => ['required', 'date'],
            'period' => ['nullable', 'integer', 'min:0', 'max:12'],
            'attendance' => ['required', 'array'],
            'attendance.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'attendance.*.status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'attendance.*.remark' => ['nullable', 'string', 'max:500'],
        ]);

        $this->authorizeClass((int) $validated['school_class_id']);

        $date = $validated['date'];
        $classId = (int) $validated['school_class_id'];
        $period = (int) ($validated['period'] ?? 0);

        // Bucket the record into the semester that actually contains the
        // marked date (falling back to the active one), so back-filling an
        // older date never pollutes the current semester's reports.
        $semester = Semester::query()
            ->whereDate('starts_at', '<=', $date)
            ->whereDate('ends_at', '>=', $date)
            ->first() ?? Semester::active();

        $className = SchoolClass::find($classId)?->name ?? 'Class';

        foreach ($validated['attendance'] as $row) {
            $studentId = (int) $row['student_id'];

            if (! $this->isEnrolledInClass($studentId, $classId)) {
                continue; // never create records for non-roster students
            }

            // whereDate keeps the lookup driver-agnostic (the stored column
            // carries a time component that a bare string compare would miss
            // on SQLite, which would otherwise blow up the unique constraint).
            $existing = Attendance::query()
                ->where('student_id', $studentId)
                ->where('school_class_id', $classId)
                ->whereDate('attendance_date', $date)
                ->where('period', $period)
                ->first();

            $attributes = [
                'semester_id' => $semester?->id,
                'status' => $row['status'],
                'remark' => trim((string) ($row['remark'] ?? '')),
            ];

            if ($existing) {
                $existing->update($attributes);
            } else {
                Attendance::create($attributes + [
                    'student_id' => $studentId,
                    'school_class_id' => $classId,
                    'attendance_date' => $date,
                    'period' => $period,
                ]);
            }

            // Parent alert on the transition into absence only — re-saving an
            // already-absent roster never spams the parent with another SMS.
            if ($row['status'] === 'absent' && $existing?->status !== 'absent') {
                $student = Student::find($studentId);

                if ($student) {
                    ParentAlerts::absence($student, $date, $className, $period);
                }
            }
        }

        return Redirect::back()->with('success', 'Attendance saved for '.$date.($period > 0 ? " · Period {$period}" : '').'.');
    }

    /**
     * Student / parent view of the linked children's attendance records.
     *
     * Summary counts + attendance rate over the active semester, plus the
     * most recent 30 records.
     */
    public function my(): Response
    {
        $students = $this->visibleStudents();

        $semester = Semester::active();

        $cards = $students->map(function (Student $student) use ($semester) {
            // The summary is scoped to the semester in SQL; the recent list
            // intentionally spans all time (most recent first).
            $semesterRecords = $student->attendances()
                ->with('semester:id,name')
                ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->get();

            $recent = $student->attendances()
                ->with('schoolClass:id,name')
                ->orderByDesc('attendance_date')
                ->orderByDesc('id')
                ->take(30)
                ->get()
                ->map(fn (Attendance $a) => [
                    'id' => $a->id,
                    'attendance_date' => $a->attendance_date->toDateString(),
                    'hijri_date' => Hijri::format($a->attendance_date),
                    'period' => $a->period,
                    'status' => $a->status,
                    'remark' => $a->remark,
                    'class_name' => $a->schoolClass?->name ?? '—',
                ])
                ->values();

            $total = max($semesterRecords->count(), 1);
            $present = $semesterRecords->where('status', 'present')->count();
            $late = $semesterRecords->where('status', 'late')->count();
            $excused = $semesterRecords->where('status', 'excused')->count();
            $absent = $semesterRecords->where('status', 'absent')->count();

            return [
                'student' => [
                    'id' => $student->id,
                    'full_name' => $student->full_name,
                    'student_number' => $student->student_number,
                ],
                'summary' => [
                    'present' => $present,
                    'late' => $late,
                    'excused' => $excused,
                    'absent' => $absent,
                    'total_days' => $semesterRecords->count(),
                    'attendance_rate' => round((($present + $late + $excused) / $total) * 100, 1),
                ],
                'recent' => $recent,
            ];
        })->values();

        return Inertia::render('Attendance/My', [
            'cards' => $cards,
            'semester_name' => $semester?->name,
        ]);
    }

    // ---------- scope helpers ----------

    /**
     * Classes the current user may mark: admin = all, teacher = the distinct
     * classes they teach.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function scopeClasses(): Collection
    {
        $user = auth()->user();

        $query = SchoolClass::query()->orderBy('name');

        if (! $user->hasRole('admin')) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            $classIds = $teacher?->classSubjects()
                ->pluck('school_class_id')
                ->unique()
                ->all() ?? [];

            if ($classIds === []) {
                return collect();
            }

            $query->whereIn('id', $classIds);
        }

        return $query->get(['id', 'name'])
            ->map(fn (SchoolClass $class) => ['id' => $class->id, 'name' => $class->name])
            ->values();
    }

    private function authorizeClass(int $classId): void
    {
        if ($classId === 0) {
            abort(403, 'No class selected.');
        }

        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        abort_if(
            ! $teacher || ! $teacher->classSubjects()->where('school_class_id', $classId)->exists(),
            403,
            'You can only mark attendance for classes you teach.'
        );
    }

    /**
     * Active students enrolled in the class (any semester, so a newly
     * created roster still works before the semester is flagged).
     *
     * @return Collection<int, Student>
     */
    private function roster(int $classId): Collection
    {
        $studentIds = Enrollment::query()
            ->where('school_class_id', $classId)
            ->where('status', 'active')
            ->pluck('student_id');

        return Student::query()
            ->whereIn('id', $studentIds)
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get();
    }

    private function isEnrolledInClass(int $studentId, int $classId): bool
    {
        return Enrollment::query()
            ->where('student_id', $studentId)
            ->where('school_class_id', $classId)
            ->where('status', 'active')
            ->exists();
    }
}
