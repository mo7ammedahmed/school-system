<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use App\Support\ResolvesVisibleStudents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class TimetableController extends Controller
{
    use ResolvesVisibleStudents;

    /**
     * Admin: manage the weekly grid for a class + semester.
     */
    public function index(Request $request): Response
    {
        $classId = $request->integer('school_class_id');
        $semesterId = $request->integer('semester_id', Semester::active()?->id ?? (int) Semester::query()->latest('id')->value('id'));

        $entries = TimetableEntry::query()
            ->with('schoolClass:id,name', 'classSubject.subject:id,name,code', 'classSubject.teacher:id,first_name,last_name')
            ->when($classId, fn (Builder $q) => $q->where('school_class_id', $classId))
            ->when($semesterId, fn (Builder $q) => $q->where('semester_id', $semesterId))
            ->orderBy('day_of_week')
            ->orderBy('period')
            ->get();

        return Inertia::render('Timetable/Index', [
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name']),
            'semesters' => Semester::query()->orderByDesc('is_active')->orderByDesc('id')->get(['id', 'name']),
            'filters' => [
                'school_class_id' => (string) $classId,
                'semester_id' => (string) $semesterId,
            ],
            'course_options' => $this->courseOptions(),
            'entries' => $entries->map(fn (TimetableEntry $e) => $this->entryPayload($e))->values(),
        ]);
    }

    /**
     * Add a lesson slot for a class.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'class_subject_id' => ['required', 'integer', 'exists:class_subject,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'period' => ['required', 'integer', 'between:1,12'],
            'room' => ['nullable', 'string', 'max:60'],
        ]);

        $classSubject = ClassSubject::findOrFail((int) $validated['class_subject_id']);

        // The chosen course must actually be taught to the chosen class.
        abort_unless((int) $classSubject->school_class_id === (int) $validated['school_class_id'], 422, 'That subject is not assigned to this class.');

        $slotTaken = TimetableEntry::query()
            ->where('school_class_id', $validated['school_class_id'])
            ->where('day_of_week', $validated['day_of_week'])
            ->where('period', $validated['period'])
            ->when(isset($validated['semester_id']), fn (Builder $q) => $q->where('semester_id', $validated['semester_id']))
            ->exists();

        if ($slotTaken) {
            return Redirect::back()->with('error', 'That day + period is already booked for this class.');
        }

        TimetableEntry::create($validated);

        return Redirect::back()->with('success', 'Lesson added to the timetable.');
    }

    public function destroy(TimetableEntry $entry): RedirectResponse
    {
        $entry->delete();

        return Redirect::back()->with('success', 'Lesson removed from the timetable.');
    }

    /**
     * Scoped weekly view: teachers see their own classes, students/parents
     * see the class they are enrolled in.
     */
    public function my(): Response
    {
        $user = auth()->user();
        $semester = Semester::active();

        if ($user->hasRole('teacher')) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            $classIds = $teacher
                ? ClassSubject::where('teacher_id', $teacher->id)->pluck('school_class_id')
                : collect();
        } else {
            $student = $this->visibleStudent();
            $classIds = collect($student?->enrolledClassIds() ?? []);
        }

        $entries = TimetableEntry::query()
            ->with('schoolClass:id,name', 'classSubject.subject:id,name,code', 'classSubject.teacher:id,first_name,last_name')
            ->whereIn('school_class_id', $classIds->all() ?: [0])
            ->when($semester, fn (Builder $q) => $q->where('semester_id', $semester->id))
            ->orderBy('day_of_week')
            ->orderBy('period')
            ->get();

        $classNames = $entries->pluck('schoolClass.name')
            ->filter()
            ->unique()
            ->values();

        return Inertia::render('Timetable/My', [
            'entries' => $entries->map(fn (TimetableEntry $e) => $this->entryPayload($e))->values(),
            'class_names' => $classNames,
            'semester_name' => $semester?->name,
            'period_count' => max((int) $entries->max('period'), 8),
        ]);
    }

    /**
     * @return Collection<int, array{id: int, school_class_id: int, subject_id: int, class_name: string, subject_name: string}>
     */
    private function courseOptions(): Collection
    {
        return ClassSubject::query()
            ->with('schoolClass:id,name', 'subject:id,name')
            ->get()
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
     * @return array<string, mixed>
     */
    private function entryPayload(TimetableEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'school_class_id' => (int) $entry->school_class_id,
            'class_subject_id' => (int) $entry->class_subject_id,
            'semester_id' => $entry->semester_id !== null ? (int) $entry->semester_id : null,
            'day_of_week' => $entry->day_of_week,
            'period' => $entry->period,
            'room' => $entry->room,
            'day_label' => $entry->day_label,
            'subject_name' => $entry->classSubject?->subject?->name ?? '—',
            'subject_code' => $entry->classSubject?->subject?->code ?? null,
            'class_name' => $entry->schoolClass?->name ?? '—',
            'teacher_name' => $entry->classSubject?->teacher?->full_name ?? null,
        ];
    }
}
