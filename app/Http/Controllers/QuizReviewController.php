<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class QuizReviewController extends Controller
{
    /**
     * Attempts on one of the teacher's quizzes.
     */
    public function attempts(Quiz $quiz): Response
    {
        $this->authorizeQuiz($quiz);

        $attempts = QuizAttempt::query()
            ->with(['student:id,first_name,last_name,student_number'])
            ->where('quiz_id', $quiz->id)
            ->where('status', '!=', QuizAttempt::STATUS_IN_PROGRESS)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Quizzes/Attempts', [
            'quiz' => ['id' => $quiz->id, 'title' => $quiz->title],
            'attempts' => $attempts,
        ]);
    }

    /**
     * Review one attempt; short answers with no points yet show grade inputs.
     */
    public function review(QuizAttempt $attempt): Response
    {
        $this->authorizeAttempt($attempt);

        $attempt->load(['student:id,first_name,last_name,student_number', 'quiz:id,title', 'answers.question']);

        $answers = $attempt->answers->map(function (QuizAnswer $answer) {
            $question = $answer->question;

            return [
                'question_id' => $question->id,
                'question_text' => $question->question_text,
                'question_type' => $question->question_type,
                'points' => $question->points,
                'chosen_option' => $answer->option_id ? $answer->option?->option_text : null,
                'correct_option' => $question->options->firstWhere('is_correct', true)?->option_text,
                'answer_text' => $answer->answer_text,
                'is_correct' => $answer->is_correct,
                'points_earned' => $answer->points_earned,
                'graded' => $answer->points_earned !== null,
            ];
        })->values();

        return Inertia::render('Quizzes/Review', [
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'score' => $attempt->score,
                'student_name' => trim(($attempt->student->first_name ?? '').' '.($attempt->student->last_name ?? '')),
                'student_number' => $attempt->student?->student_number,
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'quiz_id' => $attempt->quiz->id,
                'quiz_title' => $attempt->quiz->title,
            ],
            'answers' => $answers,
            'total_points' => (float) $attempt->quiz->questions()->sum('points'),
        ]);
    }

    /**
     * Award points to short answers; recompute and finalize the attempt.
     */
    public function grade(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $this->authorizeAttempt($attempt);

        abort_if($attempt->status === QuizAttempt::STATUS_IN_PROGRESS, 422, 'This attempt has not been submitted yet.');

        $validated = $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.points' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $questionIds = $attempt->quiz->questions()
            ->where('question_type', QuizQuestion::TYPE_SHORT_ANSWER)
            ->pluck('points', 'id');

        $graded = 0;

        foreach ($validated['grades'] as $questionId => $grade) {
            if (! $questionIds->has((int) $questionId)) {
                continue;
            }

            $answer = $attempt->answers()->where('quiz_question_id', (int) $questionId)->first();

            if (! $answer) {
                continue;
            }

            $raw = (float) ($grade['points'] ?? 0);
            $points = min($raw, (float) $questionIds[(int) $questionId]); // never exceed the question's value

            $answer->update([
                'points_earned' => $points,
                'is_correct' => $points > 0,
                'graded_by' => auth()->id(),
                'graded_at' => now(),
            ]);

            $graded++;
        }

        $attempt->refreshScore();

        return Redirect::back()->with('success', "Graded {$graded} answer(s).");
    }

    // ---------- authorization ----------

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
            'You can only review attempts for quizzes you teach.'
        );
    }

    private function authorizeAttempt(QuizAttempt $attempt): void
    {
        $this->authorizeQuiz($attempt->quiz);
    }
}
