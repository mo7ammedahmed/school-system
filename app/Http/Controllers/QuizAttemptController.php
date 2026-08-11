<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class QuizAttemptController extends Controller
{
    /**
     * The attempt screen: resume an in-progress attempt or start a new one.
     * Correct answers are deliberately NOT serialized (the client must not
     * see them before grading).
     */
    public function take(Quiz $quiz): Response|RedirectResponse
    {
        $student = $this->authorizedStudent($quiz);

        $inProgress = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('user_id', auth()->id())
            ->where('status', QuizAttempt::STATUS_IN_PROGRESS)
            ->latest('id')
            ->first();

        // Enforce the per-quiz attempt limit before starting anything new.
        if (! $inProgress && $quiz->attemptsExhausted($student->id)) {
            return Redirect::route('quizzes.available')
                ->with('error', 'You have used all of your attempts for this quiz.');
        }

        $attempt = $inProgress ?? QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => auth()->id(),
            'student_id' => $student->id,
            'started_at' => now(),
            'status' => QuizAttempt::STATUS_IN_PROGRESS,
        ]);

        $questions = $quiz->questions()
            ->with('options')
            ->get()
            ->map(fn ($question) => [
                'id' => $question->id,
                'question_type' => $question->question_type,
                'question_text' => $question->question_text,
                'points' => $question->points,
                'options' => $question->options->map(fn ($option) => [
                    'id' => $option->id,
                    'option_text' => $option->option_text,
                ]),
            ]);

        return Inertia::render('Quizzes/Take', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'duration_minutes' => $quiz->duration_minutes,
                'total_points' => $quiz->totalPoints(),
                'max_attempts' => $quiz->max_attempts,
                // The attempt currently being taken (completed + this one).
                'attempt_number' => $quiz->attemptsUsed($student->id) + 1,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'started_at' => $attempt->started_at->toIso8601String(),
            ],
            'questions' => $questions,
        ]);
    }

    /**
     * Submit the attempt: auto-grade MCQ/true-false, queue short answers for
     * the teacher. Unanswered questions become zero-scored answer rows so the
     * attempt is always fully represented.
     */
    public function submit(Request $request, Quiz $quiz, QuizAttempt $attempt): RedirectResponse
    {
        abort_if($attempt->user_id !== auth()->id() || $attempt->quiz_id !== $quiz->id, 403, 'You do not own this attempt.');

        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS) {
            return Redirect::back()->with('error', 'This attempt was already submitted.');
        }

        // Server-side time limit — the client countdown is cosmetic; this is
        // the real enforcement. The grace window absorbs the auto-submit at
        // 0:00 plus network latency without meaningfully extending the quiz.
        if ($quiz->duration_minutes) {
            $deadline = $attempt->started_at->addMinutes($quiz->duration_minutes);
            abort_if($deadline->addSeconds(60)->isPast(), 422, 'The time limit for this quiz has passed.');
        }

        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
            // question_id must be validated too, otherwise Laravel strips it
            // from the validated payload and grading cannot match questions.
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.option_id' => ['nullable', 'integer'],
            'answers.*.answer_text' => ['nullable', 'string', 'max:5000'],
        ]);

        $questions = $quiz->questions()->with('options')->get();
        $submitted = collect($validated['answers'] ?? [])->keyBy('question_id');

        $score = 0.0;
        $needsManual = false;

        foreach ($questions as $question) {
            $answer = $submitted->get($question->id);

            if ($question->isAutoGraded()) {
                $chosen = $question->options->firstWhere('id', $answer['option_id'] ?? null);
                $correct = $chosen?->is_correct === true;
                $points = $correct ? (float) $question->points : 0.0;
                $score += $points;

                QuizAnswer::create([
                    'quiz_attempt_id' => $attempt->id,
                    'quiz_question_id' => $question->id,
                    'option_id' => $chosen?->id,
                    'is_correct' => $correct,
                    'points_earned' => $points,
                ]);
            } else {
                $needsManual = true;

                QuizAnswer::create([
                    'quiz_attempt_id' => $attempt->id,
                    'quiz_question_id' => $question->id,
                    'answer_text' => $answer['answer_text'] ?? null,
                ]);
            }
        }

        $attempt->update([
            'submitted_at' => now(),
            'status' => $needsManual ? QuizAttempt::STATUS_SUBMITTED : QuizAttempt::STATUS_GRADED,
            'score' => $needsManual ? null : $score,
        ]);

        return Redirect::route('attempts.show', $attempt)->with('success', $needsManual
            ? 'Quiz submitted. Short answers are waiting for the teacher to grade.'
            : "Quiz submitted. You scored {$score} points.");
    }

    /**
     * Student result view — correct answers shown only after submission.
     */
    public function show(QuizAttempt $attempt): Response
    {
        abort_if($attempt->user_id !== auth()->id(), 403, 'You do not own this attempt.');

        return Inertia::render('Quizzes/Result', [
            'attempt' => $this->serializeResult($attempt->load(['quiz.subject', 'quiz.schoolClass', 'answers.question.options'])),
        ]);
    }

    /**
     * Flatten the attempt for display, exposing correct answers.
     */
    private function serializeResult(QuizAttempt $attempt): array
    {
        $totalPoints = (float) $attempt->quiz->totalPoints();

        return [
            'id' => $attempt->id,
            'status' => $attempt->status,
            'score' => $attempt->score,
            'total_points' => $totalPoints,
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'started_at' => $attempt->started_at->toIso8601String(),
            'quiz' => [
                'id' => $attempt->quiz->id,
                'title' => $attempt->quiz->title,
                'subject_name' => $attempt->quiz->subject?->name,
                'class_name' => $attempt->quiz->schoolClass?->name,
            ],
            'answers' => $attempt->answers->map(fn (QuizAnswer $answer) => [
                'question_id' => $answer->quiz_question_id,
                'question_text' => $answer->question->question_text,
                'question_type' => $answer->question->question_type,
                'points' => $answer->question->points,
                'chosen_option' => $answer->option_id ? $answer->option?->option_text : null,
                'correct_option' => $answer->question->options->firstWhere('is_correct', true)?->option_text,
                'answer_text' => $answer->answer_text,
                'is_correct' => $answer->is_correct,
                'points_earned' => $answer->points_earned,
            ])->values(),
        ];
    }

    private function authorizedStudent(Quiz $quiz): Student
    {
        $student = Student::where('user_id', auth()->id())->first();

        abort_if(! $student, 403, 'Only students can take quizzes.');

        abort_if($quiz->status !== Quiz::STATUS_PUBLISHED, 403, 'This quiz is not published yet.');

        abort_if(! in_array($quiz->school_class_id, $student->enrolledClassIds(), true), 403, 'This quiz is not for your class.');

        return $student;
    }
}
