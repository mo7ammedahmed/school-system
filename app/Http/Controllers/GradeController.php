<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\Pdf\ReportCardPdf;
use App\Support\ResolvesVisibleStudents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class GradeController extends Controller
{
    use ResolvesVisibleStudents;

    public const GRADE_TYPES = ['homework', 'quiz', 'midterm', 'final', 'assessment'];

    /**
     * Teacher's grade ledger: pick class + subject + semester, then see every
     * enrolled student with their entries for that course and add new ones.
     */
    public function index(Request $request): Response
    {
        $pairs = $this->scopePairs();

        $classId = $request->integer('school_class_id', $pairs->first()['school_class_id'] ?? 0);
        $subjectId = $request->integer('subject_id', $pairs->first()['subject_id'] ?? 0);
        $semesterId = $request->integer('semester_id', Semester::active()?->id ?? (int) Semester::query()->latest('id')->value('id'));

        $this->authorizePair($classId, $subjectId);

        $classSubject = ClassSubject::query()
            ->with('schoolClass:id,name', 'subject:id,name')
            ->where('school_class_id', $classId)
            ->where('subject_id', $subjectId)
            ->first();

        $roster = $this->roster($classId);

        $grades = Grade::query()
            ->where('class_subject_id', $classSubject?->id)
            ->where('semester_id', $semesterId)
            ->whereIn('student_id', $roster->pluck('id'))
            ->orderByDesc('id')
            ->get()
            ->groupBy('student_id');

        return Inertia::render('Grades/Index', [
            'pairs' => $pairs,
            'filters' => [
                'school_class_id' => (string) $classId,
                'subject_id' => (string) $subjectId,
                'semester_id' => (string) $semesterId,
            ],
            'semesters' => Semester::query()
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->get(['id', 'name']),
            'course' => $classSubject
                ? [
                    'id' => $classSubject->id,
                    'class_name' => $classSubject->schoolClass?->name ?? '—',
                    'subject_name' => $classSubject->subject?->name ?? '—',
                ]
                : null,
            'roster' => $roster->map(fn (Student $student) => [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->full_name,
                'grades' => ($grades->get($student->id) ?? collect())->map(fn (Grade $g) => [
                    'id' => $g->id,
                    'grade_type' => $g->grade_type,
                    'title' => $g->title,
                    'score' => (float) $g->score,
                    'max_score' => (float) $g->max_score,
                    'percentage' => $g->percentage(),
                    'graded_at' => $g->graded_at?->toDateString(),
                ])->values(),
            ])->values(),
        ]);
    }

    /**
     * Add a single grade entry (one per submit, from a student's row).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_subject_id' => ['required', 'integer', 'exists:class_subject,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'grade_type' => ['required', 'in:'.implode(',', self::GRADE_TYPES)],
            'title' => ['nullable', 'string', 'max:150'],
            'score' => ['required', 'numeric', 'min:0', 'max:9999'],
            'max_score' => ['required', 'numeric', 'min:0.01', 'max:9999'],
            'graded_at' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:500'],
        ]);

        $classSubject = ClassSubject::findOrFail((int) $validated['class_subject_id']);
        $this->authorizePair($classSubject->school_class_id, $classSubject->subject_id);

        // Guard: only students actually enrolled in this class can be graded.
        $enrolled = Enrollment::query()
            ->where('student_id', (int) $validated['student_id'])
            ->where('school_class_id', $classSubject->school_class_id)
            ->where('status', 'active')
            ->exists();

        abort_unless($enrolled, 422, 'This student is not enrolled in the class.');

        Grade::create([
            'student_id' => $validated['student_id'],
            'class_subject_id' => $classSubject->id,
            'semester_id' => $validated['semester_id'],
            'grade_type' => $validated['grade_type'],
            'title' => $validated['title'] ?? null,
            'score' => $validated['score'],
            'max_score' => $validated['max_score'],
            'graded_at' => $validated['graded_at'] ?? now(),
            'remark' => $validated['remark'] ?? null,
        ]);

        return Redirect::back()->with('success', 'Grade entry added.');
    }

    /**
     * Delete a grade entry (teacher owns the course).
     */
    public function destroy(Grade $grade): RedirectResponse
    {
        $this->authorizePair($grade->classSubject->school_class_id, $grade->classSubject->subject_id);

        $grade->delete();

        return Redirect::back()->with('success', 'Grade entry deleted.');
    }

    /**
     * Report card PDF download — same ownership rules as report():
     *  - the student themself / their parent (grades.view, no student param)
     *  - any teacher or admin (grades.manage, via a student param)
     */
    public function reportPdf(Request $request, ?Student $student = null): HttpResponse
    {
        // A missing linked student is a dead end for a download (the screen
        // already hides the button), so abort instead of rendering an empty card.
        $student = $this->resolveReportSubject($student);

        $semester = Semester::active();
        $card = $this->buildReportCard($student, $semester);

        $pdf = new ReportCardPdf(
            $card,
            (string) (Setting::get('school_name') ?? 'School'),
            $semester?->name,
        );

        $filename = 'report-card-'.preg_replace('/[^A-Za-z0-9._-]/', '-', $student->student_number).'.pdf';
        $binary = $pdf->output();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            // Inline so the browser viewer opens the card in a new tab.
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ])->header('Content-Length', (string) strlen($binary));
    }

    /**
     * Report card for a single student, visible to:
     *  - the student themself / their parent (grades.view)
     *  - any teacher or admin (grades.manage, via a student param)
     */
    public function report(Request $request, ?Student $student = null): Response
    {
        // No linked student (e.g. a parent with no children yet) renders an
        // empty card instead of a hard 403 — friendlier than a dead end.
        $student = $this->resolveReportSubject($student, abortWhenMissing: false);

        $semester = Semester::active();

        $card = $student
            ? $this->buildReportCard($student, $semester)
            : $this->emptyReportCard($semester);

        return Inertia::render('Grades/Report', [
            'card' => $card,
            'semester_name' => $semester?->name,
            'can_view_others' => auth()->user()->can('grades.manage'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyReportCard(?Semester $semester): array
    {
        return [
            'student' => null,
            'semester' => $semester ? ['id' => $semester->id, 'name' => $semester->name] : null,
            'school_class_name' => null,
            'subjects' => [],
            'overall_average' => 0.0,
            'letter_grade' => null,
            'attendance' => ['present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'total_days' => 0, 'attendance_rate' => 0.0],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportCard(Student $student, ?Semester $semester): array
    {
        $enrollment = $student->enrollments()
            ->where('status', 'active')
            ->latest('id')
            ->first();

        $class = $enrollment?->schoolClass;

        // All courses offered to this student's class.
        $courseIds = $class
            ? ClassSubject::where('school_class_id', $class->id)->pluck('id')
            : collect();

        $grades = Grade::query()
            ->where('student_id', $student->id)
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->when($courseIds->isNotEmpty(), fn (Builder $q) => $q->whereIn('class_subject_id', $courseIds))
            ->with('classSubject.subject:id,name,code', 'classSubject.teacher:id,first_name,last_name')
            ->get()
            ->groupBy('class_subject_id');

        $subjects = [];
        foreach ($courseIds as $courseId) {
            $courseGrades = $grades->get($courseId, collect());
            if ($courseGrades->isEmpty()) {
                continue;
            }
            $first = $courseGrades->first()->classSubject;
            $average = $courseGrades->count() > 0
                ? round($courseGrades->avg(fn (Grade $g) => $g->percentage()), 1)
                : 0.0;

            $subjects[] = [
                'class_subject_id' => (int) $courseId,
                'subject_name' => $first?->subject?->name ?? '—',
                'subject_code' => $first?->subject?->code ?? null,
                'teacher_name' => $first?->teacher?->full_name ?? null,
                'grades' => $courseGrades->sortByDesc('id')->values()->map(fn (Grade $g) => [
                    'id' => $g->id,
                    'grade_type' => $g->grade_type,
                    'title' => $g->title,
                    'score' => (float) $g->score,
                    'max_score' => (float) $g->max_score,
                    'percentage' => $g->percentage(),
                    'graded_at' => $g->graded_at?->toDateString(),
                ]),
                'average_percent' => $average,
            ];
        }

        usort($subjects, fn ($a, $b) => strcmp($a['subject_name'], $b['subject_name']));

        $overall = $subjects !== []
            ? round(array_sum(array_column($subjects, 'average_percent')) / count($subjects), 1)
            : 0.0;

        $attendance = $this->attendanceSummary($student, $semester);

        return [
            'student' => [
                'id' => $student->id,
                'full_name' => $student->full_name,
                'student_number' => $student->student_number,
            ],
            'semester' => $semester ? ['id' => $semester->id, 'name' => $semester->name] : null,
            'school_class_name' => $class?->name ?? '—',
            'subjects' => $subjects,
            'overall_average' => $overall,
            'letter_grade' => $this->letterGrade($overall),
            'attendance' => $attendance,
        ];
    }

    /**
     * @return array{present: int, late: int, excused: int, absent: int, total_days: int, attendance_rate: float}
     */
    private function attendanceSummary(Student $student, ?Semester $semester): array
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

    private function letterGrade(float $average): string
    {
        return match (true) {
            $average >= 90 => 'A',
            $average >= 80 => 'B',
            $average >= 70 => 'C',
            $average >= 60 => 'D',
            default => 'F',
        };
    }

    // ---------- scope helpers ----------

    /**
     * The student whose report card is being requested:
     *  - an explicit student (teachers/admins, grades.manage)
     *  - otherwise the current user's own linked student (student/parent,
     *    grades.view)
     *
     * Shared by the on-screen card and the PDF download so the ownership
     * rule lives in exactly one place.
     */
    private function resolveReportSubject(?Student $student, bool $abortWhenMissing = true): ?Student
    {
        if ($student) {
            abort_unless(auth()->user()->can('grades.manage'), 403, 'You can only view your own report card.');

            return $student;
        }

        $student = $this->visibleStudent();
        abort_if($abortWhenMissing && ! $student, 404, 'No linked student found for your account.');

        return $student;
    }

    /**
     * @return Collection<int, array{school_class_id: int, subject_id: int, class_name: string, subject_name: string}>
     */
    private function scopePairs(): Collection
    {
        $user = auth()->user();

        $query = ClassSubject::query()
            ->whereNotNull('subject_id')
            ->with(['schoolClass:id,name', 'subject:id,name']);

        if (! $user->hasRole('admin')) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            if (! $teacher) {
                return collect();
            }
            $query->where('teacher_id', $teacher->id);
        }

        return $query->get()->map(fn (ClassSubject $cs) => [
            'school_class_id' => (int) $cs->school_class_id,
            'subject_id' => (int) $cs->subject_id,
            'class_name' => $cs->schoolClass?->name ?? 'Unknown class',
            'subject_name' => $cs->subject?->name ?? 'Unknown subject',
        ])->values();
    }

    private function authorizePair(int $schoolClassId, int $subjectId): void
    {
        if ($schoolClassId === 0 || $subjectId === 0) {
            abort(403, 'Select a class and subject.');
        }

        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        abort_if(
            ! $teacher || ! $teacher->teaches($schoolClassId, $subjectId),
            403,
            'You can only grade classes you teach.'
        );
    }

    /**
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
}
