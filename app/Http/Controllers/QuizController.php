<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    /**
     * Teacher/admin management list (scoped to what the teacher teaches).
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $teacher = Teacher::where('user_id', $user->id)->first();
        $isAdmin = $user->hasRole('admin');
        $pairs = $isAdmin ? [] : ($teacher?->teachingPairs() ?? []);

        $quizzes = Quiz::query()
            ->with(['subject:id,name', 'schoolClass:id,name', 'semester:id,name'])
            ->withCount(['questions', 'attempts'])
            ->when(! $isAdmin, function ($q) use ($pairs) {
                // A teacher-role user with no linked Teacher record (or no
                // assignments yet) sees nothing — never the whole system.
                if ($pairs === []) {
                    return $q->whereRaw('1 = 0');
                }

                return $q->where(function ($w) use ($pairs) {
                    foreach ($pairs as $pair) {
                        $w->orWhere(fn ($x) => $x
                            ->where('school_class_id', $pair['school_class_id'])
                            ->where('subject_id', $pair['subject_id']));
                    }
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Quizzes/Index', [
            'quizzes' => $quizzes,
            'filters' => [
                'status' => $request->string('status'),
                'school_class_id' => $request->string('school_class_id'),
                'subject_id' => $request->string('subject_id'),
            ],
            'classes' => $this->scopeClasses(),
            'subjects' => $this->scopeSubjects(),
        ]);
    }

    /**
     * Student list — published quizzes for their enrolled classes, with the
     * student's own attempt stats (used count, policy score, next action).
     */
    public function available(Request $request): Response
    {
        $user = auth()->user();
        $student = Student::where('user_id', $user->id)->first();
        $classIds = $student?->enrolledClassIds() ?? [];

        $quizzes = Quiz::query()
            ->published()
            ->with(['subject:id,name', 'schoolClass:id,name'])
            ->withCount('questions')
            ->with(['attempts' => fn ($q) => $q->where('user_id', $user->id)->orderByDesc('id')])
            ->when($classIds !== [], fn ($q) => $q->whereIn('school_class_id', $classIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Annotate each quiz with the student's stats, computed from the
        // already-loaded attempts (no extra queries).
        $quizzes->through(function (Quiz $quiz) {
            $attempts = collect($quiz->attempts);
            $completed = $attempts->reject(fn ($a) => $a->status === QuizAttempt::STATUS_IN_PROGRESS)->values();

            $bestAttempt = $completed->filter(fn ($a) => $a->score !== null)
                ->sortByDesc(fn ($a) => (float) $a->score)
                ->first();
            $lastAttempt = $completed->sortByDesc(fn ($a) => $a->submitted_at)->first();
            $policyAttempt = $quiz->policyAttempt($completed);

            $quiz->setAttribute('my_attempts_count', $completed->count());
            $quiz->setAttribute('my_best_score', $bestAttempt?->score);
            $quiz->setAttribute('my_last_score', $lastAttempt?->score);
            $quiz->setAttribute('policy_score', $policyAttempt?->score);
            $quiz->setAttribute('result_attempt_id', $policyAttempt?->id);
            $quiz->setAttribute('in_progress_attempt_id', $attempts->firstWhere('status', QuizAttempt::STATUS_IN_PROGRESS)?->id);
            $quiz->setAttribute('max_attempts_reached', $quiz->max_attempts !== null && $completed->count() >= $quiz->max_attempts);
            unset($quiz->attempts);

            return $quiz;
        });

        return Inertia::render('Quizzes/StudentIndex', [
            'quizzes' => $quizzes,
            'student' => $student ? ['id' => $student->id, 'full_name' => $student->full_name] : null,
        ]);
    }

    /**
     * Teacher analytics: class average, per-question difficulty, at-risk
     * students. Only completed attempts count, and the quiz's score policy
     * (best vs last) decides which attempt represents each student.
     */
    public function analytics(Quiz $quiz): Response
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject:id,name', 'schoolClass:id,name']);
        $questions = $quiz->questions()->get();
        $totalPoints = (float) $questions->sum('points');
        $enrolled = Enrollment::query()
            ->where('school_class_id', $quiz->school_class_id)
            ->where('status', 'active')
            ->count();

        $completed = $quiz->attempts()
            ->with(['student:id,first_name,last_name,student_number', 'answers'])
            ->where('status', '!=', QuizAttempt::STATUS_IN_PROGRESS)
            ->orderByDesc('submitted_at')
            ->get();

        $policyAttempts = $completed
            ->groupBy('student_id')
            ->map(fn ($attempts) => $quiz->policyAttempt($attempts))
            ->filter()
            ->values();

        $scored = $policyAttempts->filter(fn ($a) => $a->score !== null);

        $averagePercent = $scored->isNotEmpty() && $totalPoints > 0
            ? round($scored->avg(fn ($a) => (float) $a->score) / $totalPoints * 100, 1)
            : null;

        $difficulty = $questions->map(function ($question) use ($policyAttempts) {
            $answers = $policyAttempts->flatMap(fn ($a) => $a->answers->where('quiz_question_id', $question->id));
            $graded = $answers->filter(fn ($a) => $a->is_correct !== null);
            $correct = $graded->filter(fn ($a) => $a->is_correct)->count();

            return [
                'id' => $question->id,
                'question_text' => $question->question_text,
                'question_type' => $question->question_type,
                'points' => (float) $question->points,
                'attempted_count' => $graded->count(),
                'correct_count' => $correct,
                'correct_percent' => $graded->isNotEmpty()
                    ? round($correct / $graded->count() * 100, 1)
                    : null,
            ];
        })->values();

        $threshold = 50.0;
        $students = $scored
            ->map(function ($attempt) use ($completed, $totalPoints, $threshold) {
                $percent = $totalPoints > 0 ? round((float) $attempt->score / $totalPoints * 100, 1) : 0.0;

                return [
                    'student_id' => $attempt->student_id,
                    'name' => trim(($attempt->student->first_name ?? '').' '.($attempt->student->last_name ?? '')),
                    'student_number' => $attempt->student?->student_number,
                    'score' => (float) $attempt->score,
                    'percent' => $percent,
                    'attempts_count' => $completed->where('student_id', $attempt->student_id)->count(),
                    'status' => $attempt->status,
                    'at_risk' => $percent < $threshold,
                ];
            })
            ->sortBy('percent')
            ->values();

        return Inertia::render('Quizzes/Analytics', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'subject_name' => $quiz->subject?->name,
                'class_name' => $quiz->schoolClass?->name,
                'total_points' => $totalPoints,
                'questions_count' => $questions->count(),
                'max_attempts' => $quiz->max_attempts,
                'score_policy' => $quiz->score_policy,
            ],
            'summary' => [
                'enrolled' => $enrolled,
                'took' => $scored->count(),
                'completion_rate' => $enrolled > 0 ? round($scored->count() / $enrolled * 100, 1) : 0.0,
                'average_percent' => $averagePercent,
                'total_attempts' => $completed->count(),
                'avg_attempts' => $completed->isNotEmpty()
                    ? round($completed->count() / $completed->unique('student_id')->count(), 2)
                    : 0.0,
                'at_risk_count' => $students->filter(fn ($row) => $row['at_risk'])->count(),
                'at_risk_threshold' => $threshold,
            ],
            'difficulty' => $difficulty,
            'students' => $students,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Quizzes/Create', [
            'pairs' => $this->scopePairs(),
            'semesters' => $this->semesters(),
        ]);
    }

    public function edit(Quiz $quiz): Response
    {
        $this->authorizeQuiz($quiz);

        return Inertia::render('Quizzes/Edit', [
            'quiz' => $quiz->load(['questions.options']),
            'pairs' => $this->scopePairs(),
            'semesters' => $this->semesters(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateQuiz($request);
        $this->authorizeQuizScope($validated['school_class_id'], $validated['subject_id']);

        $quiz = DB::transaction(function () use ($validated) {
            $quiz = Quiz::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'subject_id' => $validated['subject_id'],
                'school_class_id' => $validated['school_class_id'],
                'semester_id' => $validated['semester_id'] ?? null,
                'duration_minutes' => $validated['duration_minutes'] ?? null,
                'max_attempts' => $validated['max_attempts'] ?? null,
                'score_policy' => $validated['score_policy'] ?? Quiz::SCORE_POLICY_LAST,
                'status' => $validated['status'],
                'teacher_id' => Teacher::where('user_id', auth()->id())->value('id'),
            ]);

            $this->saveQuestions($quiz, $validated['questions']);

            return $quiz;
        });

        return Redirect::route('quizzes.index')->with('success', "Quiz \"{$quiz->title}\" saved.");
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $validated = $this->validateQuiz($request);
        $this->authorizeQuizScope($validated['school_class_id'], $validated['subject_id']);

        $questionsChanged = $this->questionsDiffer($quiz, $validated['questions']);

        // Replacing questions deletes their options AND the quiz_answers that
        // cascade from them — wiping submitted attempts' review data. Allow
        // meta edits freely, but refuse question changes once students have
        // submitted.
        abort_if(
            $questionsChanged
                && $quiz->attempts()->where('status', '!=', QuizAttempt::STATUS_IN_PROGRESS)->exists(),
            422,
            'This quiz already has submitted attempts — its questions cannot be changed.'
        );

        DB::transaction(function () use ($quiz, $validated, $questionsChanged) {
            $quiz->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'subject_id' => $validated['subject_id'],
                'school_class_id' => $validated['school_class_id'],
                'semester_id' => $validated['semester_id'] ?? null,
                'duration_minutes' => $validated['duration_minutes'] ?? null,
                'max_attempts' => $validated['max_attempts'] ?? null,
                'score_policy' => $validated['score_policy'] ?? Quiz::SCORE_POLICY_LAST,
                'status' => $validated['status'],
            ]);

            if ($questionsChanged) {
                $quiz->questions()->delete();
                $this->saveQuestions($quiz, $validated['questions']);
            }
        });

        return Redirect::route('quizzes.index')->with('success', "Quiz \"{$quiz->title}\" updated.");
    }

    /**
     * Whether the incoming question set differs from what is stored.
     *
     * @param  array<int, array<string, mixed>>  $incoming
     */
    private function questionsDiffer(Quiz $quiz, array $incoming): bool
    {
        $stored = $quiz->questions()->with('options')->get()->map(function (QuizQuestion $q) {
            return [
                'question_type' => $q->question_type,
                'question_text' => $q->question_text,
                'points' => (string) $q->points,
                'options' => $q->options->sortBy('id')->map(fn (QuizOption $o) => [
                    'option_text' => $o->option_text,
                    'is_correct' => (bool) $o->is_correct,
                ])->values()->all(),
            ];
        })->values()->all();

        $parsed = collect($incoming)->map(function (array $q) {
            return [
                'question_type' => $q['question_type'],
                'question_text' => $q['question_text'],
                'points' => (string) $q['points'],
                'options' => collect($q['options'] ?? [])->sortBy('option_text')->map(fn (array $o) => [
                    'option_text' => $o['option_text'],
                    'is_correct' => (bool) ($o['is_correct'] ?? false),
                ])->values()->all(),
            ];
        })->values()->all();

        return $stored != $parsed;
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $quiz->delete();

        return Redirect::back()->with('success', 'Quiz deleted.');
    }

    // ---------- helpers ----------

    /**
     * @return array<string, mixed>
     */
    private function validateQuiz(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            // Optional so older payloads keep working; store()/update() default it.
            'score_policy' => ['sometimes', 'in:'.Quiz::SCORE_POLICY_BEST.','.Quiz::SCORE_POLICY_LAST],
            'status' => ['required', 'in:draft,published'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_type' => ['required', 'in:mcq,true_false,short_answer'],
            'questions.*.question_text' => ['required', 'string', 'max:2000'],
            'questions.*.points' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.option_text' => ['required_with:questions.*.options', 'string', 'max:300'],
            'questions.*.options.*.is_correct' => ['sometimes', 'boolean'],
        ], [
            'questions.required' => 'Add at least one question.',
            'questions.*.question_text.required' => 'Question text is required.',
        ]);
    }

    /**
     * Persist questions with options (MCQ/true-false need exactly one correct).
     *
     * @param  array<int, array<string, mixed>>  $questions
     */
    private function saveQuestions(Quiz $quiz, array $questions): void
    {
        foreach ($questions as $index => $question) {
            $type = $question['question_type'];
            $options = $question['options'] ?? [];

            if (in_array($type, [QuizQuestion::TYPE_MCQ, QuizQuestion::TYPE_TRUE_FALSE], true)) {
                $correctCount = collect($options)->filter(fn ($o) => ! empty($o['is_correct']))->count();
                abort_if($correctCount !== 1, 422, 'Each choice question needs exactly one correct answer.');
            }

            $saved = QuizQuestion::create([
                'quiz_id' => $quiz->id,
                'question_type' => $type,
                'question_text' => $question['question_text'],
                'points' => $question['points'],
                'sort_order' => $index,
            ]);

            foreach ($options as $optionIndex => $option) {
                QuizOption::create([
                    'quiz_question_id' => $saved->id,
                    'option_text' => $option['option_text'],
                    'is_correct' => ! empty($option['is_correct']),
                    'sort_order' => $optionIndex,
                ]);
            }
        }
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        abort_if(
            ! $teacher || ($teacher->id !== $quiz->teacher_id && ! $teacher->teaches($quiz->school_class_id, $quiz->subject_id)),
            403,
            'You can only manage quizzes for classes you teach.'
        );
    }

    private function authorizeQuizScope(int $schoolClassId, int $subjectId): void
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        abort_if(! $teacher || ! $teacher->teaches($schoolClassId, $subjectId), 403, 'You can only create quizzes for classes you teach.');
    }

    /**
     * Distinct classes available to the current user.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function scopeClasses(): Collection
    {
        return $this->scopePairs()
            ->unique('school_class_id')
            ->map(fn ($pair) => ['id' => $pair['school_class_id'], 'name' => $pair['class_name']])
            ->values();
    }

    /**
     * Distinct subjects available to the current user.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function scopeSubjects(): Collection
    {
        return $this->scopePairs()
            ->unique('subject_id')
            ->map(fn ($pair) => ['id' => $pair['subject_id'], 'name' => $pair['subject_name']])
            ->values();
    }

    /**
     * Class+subject pairs available to the current user (teacher scope).
     *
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

    /**
     * @return Collection<int, array{id: int, name: string}>
     */
    private function semesters(): Collection
    {
        return Semester::query()
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'name']);
    }
}
