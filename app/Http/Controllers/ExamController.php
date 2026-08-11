<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\Pdf\ExamCalendarPdf;
use App\Support\ResolvesVisibleStudents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExamController extends Controller
{
    use ResolvesVisibleStudents;

    /**
     * Manage the exams calendar — admins see every class, teachers their own.
     */
    public function index(Request $request): Response
    {
        $classId = $request->integer('school_class_id');
        $semesterId = $request->integer('semester_id', Semester::active()?->id ?? (int) Semester::query()->latest('id')->value('id'));

        $entries = $this->baseQuery()
            ->withCount('results')
            ->when($classId, fn (Builder $q) => $q->where('school_class_id', $classId))
            ->when($semesterId, fn (Builder $q) => $q->where('semester_id', $semesterId))
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        $teacherId = $this->currentTeacherId();

        return Inertia::render('Exams/Index', [
            'classes' => $this->manageableClasses(),
            'semesters' => Semester::query()->orderByDesc('is_active')->orderByDesc('id')->get(['id', 'name', 'is_active']),
            'course_options' => $this->courseOptions(),
            'filters' => [
                'school_class_id' => (string) $classId,
                'semester_id' => (string) $semesterId,
            ],
            'exams' => $entries
                ->map(fn (Exam $exam) => $this->payload($exam) + ['can_delete' => $this->mayDelete($exam, $teacherId)])
                ->values(),
        ]);
    }

    /**
     * Download the exams calendar as a PDF — honors the same class + semester
     * filters as the manage screen, scoped to the current teacher's classes.
     */
    public function export(Request $request): HttpResponse
    {
        $classId = $request->integer('school_class_id');
        $semesterId = $request->integer('semester_id', Semester::active()?->id ?? (int) Semester::query()->latest('id')->value('id'));

        $entries = $this->baseQuery()
            ->when($classId, fn (Builder $q) => $q->where('school_class_id', $classId))
            ->when($semesterId, fn (Builder $q) => $q->where('semester_id', $semesterId))
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        $schoolName = (string) (Setting::get('school_name') ?? 'School');
        $className = $classId ? (SchoolClass::find($classId)?->name ?? 'All classes') : 'All classes';
        $semesterName = $semesterId ? (Semester::find($semesterId)?->name ?? 'All semesters') : 'All semesters';

        $statusCount = fn (string $status) => $entries->where('status', $status)->count();

        $pdf = new ExamCalendarPdf(
            'Exams Calendar',
            $schoolName.' — Generated '.now()->format('Y-m-d H:i'),
            'Class: '.$className.' · Semester: '.$semesterName,
            'Exams: '.$entries->count()
                .' · Scheduled: '.$statusCount('scheduled')
                .' · In progress: '.$statusCount('in_progress')
                .' · Completed: '.$statusCount('completed'),
        );

        if ($entries->isEmpty()) {
            $pdf->addNote('No exams scheduled for this selection.');
        }

        foreach ($entries as $exam) {
            // Only join the parts that exist — avoids byte-level trim guessing
            // on the em-dash separator.
            $time = implode(' — ', array_filter([$exam->start_time, $exam->end_time])) ?: '—';

            $pdf->addRow([
                $exam->exam_date?->format('d M Y') ?? '—',
                $time !== '' ? $time : '—',
                $exam->classSubject?->subject?->name ?? '—',
                ucfirst((string) $exam->exam_type),
                $exam->room ?? '—',
                $exam->classSubject?->teacher?->full_name ?? '—',
                ucfirst(str_replace('_', ' ', (string) $exam->status)),
            ]);
        }

        $filename = 'exams-calendar-'.preg_replace('/[^A-Za-z0-9._-]/', '-', $className).'.pdf';
        $binary = $pdf->output();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            // Inline so the browser viewer opens the calendar in a new tab.
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ])->header('Content-Length', (string) strlen($binary));
    }

    /**
     * Schedule an exam.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'class_subject_id' => ['required', 'integer', 'exists:class_subject,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'title' => ['required', 'string', 'max:120'],
            'exam_type' => ['required', 'string', Rule::in(Exam::TYPES)],
            'exam_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'max_score' => ['nullable', 'numeric', 'min:0.01', 'max:9999'],
        ]);

        $this->authorizeEntry($validated['school_class_id'], $validated['class_subject_id']);

        // A null start_time becomes whereNull (Laravel convention), so two
        // same-day exams without a time are still caught as one slot.
        $slotTaken = Exam::query()
            ->where('school_class_id', $validated['school_class_id'])
            ->whereDate('exam_date', $validated['exam_date'])
            ->where('start_time', $validated['start_time'] ?? null)
            ->when(isset($validated['semester_id']), fn (Builder $q) => $q->where('semester_id', $validated['semester_id']))
            ->exists();

        if ($slotTaken) {
            return Redirect::back()->with('error', 'That date + time is already booked for this class.');
        }

        Exam::create($validated + ['max_score' => $validated['max_score'] ?? 100]);

        return Redirect::back()->with('success', 'Exam scheduled.');
    }

    /**
     * Move an exam through its lifecycle: scheduled → in progress → completed.
     * Forward moves are always fine; the only backward move is reopening a
     * completed exam (to fix results), which returns it to in progress.
     */
    public function status(Exam $exam, Request $request): RedirectResponse
    {
        $this->authorizeEntry((int) $exam->school_class_id, (int) $exam->class_subject_id);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Exam::STATUSES)],
        ]);

        $order = array_flip(Exam::STATUSES); // scheduled=0, in_progress=1, completed=2
        $current = $exam->status;
        $target = $validated['status'];

        $isReopen = $current === 'completed' && $target === 'in_progress';
        if ($order[$target] < $order[$current] && ! $isReopen) {
            return Redirect::back()->with('error', 'That status change is not allowed.');
        }

        $exam->update(['status' => $target]);

        $label = match ($target) {
            'in_progress' => 'in progress',
            'completed' => 'completed',
            default => 'scheduled',
        };

        return Redirect::back()->with('success', "Exam marked as {$label}.");
    }

    /**
     * The results-entry screen: every enrolled student with any saved result.
     * Entry is locked until the exam is in progress or completed.
     */
    public function results(Exam $exam): Response
    {
        $this->authorizeEntry((int) $exam->school_class_id, (int) $exam->class_subject_id);

        $students = $this->roster($exam->school_class_id);
        $results = $exam->results()
            ->whereIn('student_id', $students->pluck('id')->all() ?: [0])
            ->get()
            ->keyBy('student_id');

        return Inertia::render('Exams/Results', [
            'exam' => $this->payload($exam) + ['can_manage' => true],
            'students' => $students->map(fn (Student $student) => [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->full_name,
                'result' => $results->get($student->id) ? [
                    'id' => $results->get($student->id)->id,
                    'score' => (float) $results->get($student->id)->score,
                    'max_score' => (float) $results->get($student->id)->max_score,
                    'remark' => $results->get($student->id)->remark,
                    'graded_at' => $results->get($student->id)->graded_at?->toDateString(),
                ] : null,
            ])->values(),
            'entry_locked' => $exam->status === 'scheduled',
        ]);
    }

    /**
     * Bulk-save results for one exam. Each result is mirrored into the grades
     * ledger (linked by exam_result_id) so the report card picks it up.
     */
    public function storeResults(Exam $exam, Request $request): RedirectResponse
    {
        $this->authorizeEntry((int) $exam->school_class_id, (int) $exam->class_subject_id);

        abort_if($exam->status === 'scheduled', 422, 'Results can only be entered once the exam has started.');

        $validated = $request->validate([
            'results' => ['required', 'array'],
            'results.*.student_id' => ['required', 'integer', 'exists:students,id'],
            // Blank rows are skipped — the teacher fills in only who they grade.
            'results.*.score' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'results.*.max_score' => ['nullable', 'numeric', 'min:0.01', 'max:9999'],
            'results.*.remark' => ['nullable', 'string', 'max:255'],
        ]);

        // Same roster rule as the results screen and GradeController: enrolled
        // AND with an active student record.
        $students = $this->roster($exam->school_class_id);
        $rosterIds = $students->pluck('id');

        $saved = 0;
        foreach ($validated['results'] as $row) {
            if ($row['score'] === null || $row['score'] === '') {
                continue;
            }

            $studentId = (int) $row['student_id'];
            abort_unless($rosterIds->contains($studentId), 422, 'One of the students is not enrolled in this class.');

            $effectiveMax = $row['max_score'] ?: $exam->max_score;
            abort_if((float) $row['score'] > (float) $effectiveMax, 422, 'A score cannot be higher than the exam total.');

            $result = ExamResult::updateOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $studentId],
                [
                    'score' => $row['score'],
                    'max_score' => $effectiveMax,
                    'remark' => $row['remark'] ?? null,
                    'graded_at' => now(),
                ]
            );

            $this->mirrorGrade($result, $exam);
            $saved++;
        }

        abort_unless($saved > 0, 422, 'Enter at least one score before saving.');

        return Redirect::back()->with('success', 'Exam results saved.');
    }

    /**
     * Remove one student's result — the mirrored grade entry goes with it.
     */
    public function destroyResult(ExamResult $result): RedirectResponse
    {
        $this->authorizeEntry((int) $result->exam->school_class_id, (int) $result->exam->class_subject_id);

        Grade::where('exam_result_id', $result->id)->delete();
        $result->delete();

        return Redirect::back()->with('success', 'Result removed.');
    }

    public function destroy(Exam $exam): RedirectResponse
    {
        $this->authorizeEntry((int) $exam->school_class_id, (int) $exam->class_subject_id);

        $exam->delete();

        return Redirect::back()->with('success', 'Exam removed from the calendar.');
    }

    /**
     * Scoped calendar: teachers see their own classes, students/parents the
     * class they are enrolled in.
     */
    public function my(): Response
    {
        $user = auth()->user();
        $semester = Semester::active();

        $classIds = $this->myClassIds();

        $exams = Exam::query()
            ->with('schoolClass:id,name', 'classSubject.subject:id,name,code', 'classSubject.teacher:id,first_name,last_name')
            ->whereIn('school_class_id', $classIds->all() ?: [0])
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        // The reminder opt-out rows: students see themselves, parents each
        // child, teachers nothing (empty array hides the card).
        $reminderStudents = $user->hasRole('teacher')
            ? collect()
            : $this->visibleStudents();

        return Inertia::render('Exams/My', [
            'exams' => $exams->map(fn (Exam $exam) => $this->payload($exam))->values(),
            'class_names' => $exams->pluck('schoolClass.name')->filter()->unique()->values(),
            'semester_name' => $semester?->name,
            'teacher_view' => $user->hasRole('teacher'),
            'reminder_students' => $reminderStudents->map(fn (Student $student) => [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'student_name' => $student->full_name,
                'reminders_enabled' => (bool) $student->exam_reminders_enabled,
            ])->values(),
        ]);
    }

    /**
     * One-click opt-out per student: the student toggles their own account,
     * a parent toggles any of their children, nobody else.
     */
    public function toggleReminders(Student $student, Request $request): RedirectResponse
    {
        abort_unless(
            $this->visibleStudents()->contains('id', $student->id),
            403,
            'You can only manage reminders for your own children.',
        );

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $student->update(['exam_reminders_enabled' => $validated['enabled']]);

        return Redirect::back()->with(
            'success',
            $validated['enabled'] ? 'Email reminders turned on.' : 'Email reminders turned off.',
        );
    }

    /**
     * Exams scoped to the current user's classes (teachers) or enrolled class.
     *
     * @return Collection<int, int>
     */
    private function myClassIds(): Collection
    {
        $user = auth()->user();

        if ($user->hasRole('teacher')) {
            $teacher = Teacher::where('user_id', $user->id)->first();

            return $teacher
                ? ClassSubject::where('teacher_id', $teacher->id)->pluck('school_class_id')
                : collect();
        }

        // A parent may have children in different classes — merge them all,
        // not just the first child's class.
        $classIds = $this->visibleStudents()
            ->flatMap(fn ($student) => $student->enrolledClassIds())
            ->unique();

        return $classIds->values();
    }

    /**
     * Classes the current user may manage exams for (all for admin, own for teachers).
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function manageableClasses(): Collection
    {
        $user = auth()->user();

        $query = SchoolClass::query();

        if (! $user->hasRole('admin')) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            $classIds = $teacher
                ? ClassSubject::where('teacher_id', $teacher->id)->pluck('school_class_id')
                : collect();

            $query->whereIn('id', $classIds->all() ?: [0]);
        }

        return $query->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Courses the current user may attach exams to.
     *
     * @return Collection<int, array{id: int, school_class_id: int, subject_id: int, class_name: string, subject_name: string}>
     */
    private function courseOptions(): Collection
    {
        $user = auth()->user();

        $query = ClassSubject::query()
            ->with('schoolClass:id,name', 'subject:id,name')
            ->whereNotNull('subject_id');

        if (! $user->hasRole('admin')) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            if (! $teacher) {
                return collect();
            }
            $query->where('teacher_id', $teacher->id);
        }

        return $query->get()
            ->map(fn (ClassSubject $cs) => [
                'id' => $cs->id,
                'school_class_id' => (int) $cs->school_class_id,
                'subject_id' => (int) $cs->subject_id,
                'class_name' => $cs->schoolClass?->name ?? 'Unknown class',
                'subject_name' => $cs->subject?->name ?? 'Unknown subject',
            ])
            ->values();
    }

    /**
     * The chosen course must be taught to the chosen class, and (for teachers)
     * must be one the current teacher actually teaches.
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

    /**
     * Write the exam result into the grades ledger so the report card (and the
     * grade ledger) show it. The link is one-way per result via exam_result_id.
     */
    private function mirrorGrade(ExamResult $result, Exam $exam): void
    {
        Grade::updateOrCreate(
            ['exam_result_id' => $result->id],
            [
                'student_id' => $result->student_id,
                'class_subject_id' => $exam->class_subject_id,
                'semester_id' => $exam->semester_id,
                'grade_type' => $exam->exam_type,
                'title' => $exam->title,
                'score' => $result->score,
                'max_score' => $result->max_score,
                'graded_at' => $result->graded_at,
                'remark' => $result->remark,
            ]
        );
    }

    /**
     * Scope the base exam query to the current user's manageable classes.
     */
    private function baseQuery(): Builder
    {
        $query = Exam::query()
            ->with('schoolClass:id,name', 'classSubject.subject:id,name,code', 'classSubject.teacher:id,first_name,last_name');

        $user = auth()->user();

        if (! $user->hasRole('admin')) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            $classIds = $teacher
                ? ClassSubject::where('teacher_id', $teacher->id)->pluck('school_class_id')
                : collect();

            $query->whereIn('school_class_id', $classIds->all() ?: [0]);
        }

        return $query;
    }

    /**
     * The chosen course must be taught to the chosen class, and (for teachers)
     * must be one the current teacher actually teaches.
     */
    private function authorizeEntry(int $schoolClassId, int $classSubjectId): void
    {
        $classSubject = ClassSubject::find($classSubjectId);

        abort_unless($classSubject, 422, 'That subject does not exist.');
        abort_unless((int) $classSubject->school_class_id === $schoolClassId, 422, 'That subject is not assigned to this class.');

        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();
        abort_unless(
            $teacher && (int) $teacher->id === (int) $classSubject->teacher_id,
            403,
            'You can only schedule exams for classes you teach.',
        );
    }

    /**
     * The current user's teacher id, or null when they are not a teacher record.
     */
    private function currentTeacherId(): ?int
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return null;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        return $teacher?->id !== null ? (int) $teacher->id : null;
    }

    /**
     * Whether the current user may remove this exam: admins always, teachers
     * only when the course is theirs (matches authorizeEntry on delete).
     */
    private function mayDelete(Exam $exam, ?int $teacherId): bool
    {
        if ($teacherId === null) {
            return true;
        }

        return (int) $exam->classSubject?->teacher_id === $teacherId;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Exam $exam): array
    {
        return [
            'id' => $exam->id,
            'school_class_id' => (int) $exam->school_class_id,
            'class_subject_id' => (int) $exam->class_subject_id,
            'semester_id' => $exam->semester_id !== null ? (int) $exam->semester_id : null,
            'title' => $exam->title,
            'exam_type' => $exam->exam_type,
            'exam_date' => $exam->exam_date?->toDateString(),
            'start_time' => $exam->start_time,
            'end_time' => $exam->end_time,
            'room' => $exam->room,
            'notes' => $exam->notes,
            'status' => $exam->status,
            'max_score' => (float) $exam->max_score,
            'results_count' => $exam->results_count ?? 0,
            'subject_name' => $exam->classSubject?->subject?->name ?? '—',
            'subject_code' => $exam->classSubject?->subject?->code ?? null,
            'class_name' => $exam->schoolClass?->name ?? '—',
            'teacher_name' => $exam->classSubject?->teacher?->full_name ?? null,
        ];
    }
}
