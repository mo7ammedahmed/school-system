<?php

namespace App\Support;

use App\Models\ClassSubject;
use App\Models\Exam;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\QuizAttempt;
use App\Models\Teacher;
use App\Models\User;

/**
 * Counts of items that need attention on each management screen — overdue
 * invoices, fresh leads, quiz attempts awaiting grading, exams running now.
 * Folded into the bell snapshot so the sidebar badges stay live without any
 * extra requests, and every count respects the same role scoping as the
 * screen it decorates (a teacher only ever sees their own classes).
 */
class PendingCounts
{
    /**
     * @return array{invoices: int, leads: int, quizzes: int, materials: int, exams: int}
     */
    public static function for(User $user): array
    {
        $zero = ['invoices' => 0, 'leads' => 0, 'quizzes' => 0, 'materials' => 0, 'exams' => 0];

        // Fast path: users with none of the management permissions (students,
        // parents) get all zeros without a single extra query on the request.
        if (! $user->canAny(['finance.view', 'leads.manage', 'quizzes.manage', 'exams.manage'])) {
            return $zero;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();
        $isAdmin = $user->hasRole('admin');

        return [
            // Overdue invoices are the finance team's urgent queue.
            'invoices' => $user->can('finance.view')
                ? (int) Invoice::query()->where('status', Invoice::STATUS_OVERDUE)->count()
                : 0,

            // Fresh submissions at the top of the leads pipeline.
            'leads' => $user->can('leads.manage')
                ? (int) Lead::query()->where('status', 'new')->count()
                : 0,

            // Attempts left in 'submitted' are waiting for short-answer review
            // (auto-graded quizzes finalize themselves on submit). Scoped to
            // the same (class, subject) pairs as the Quizzes screen — one
            // whereHas subquery, no intermediate id lists.
            'quizzes' => $user->can('quizzes.manage')
                ? (int) QuizAttempt::query()
                    ->where('status', QuizAttempt::STATUS_SUBMITTED)
                    ->when(! $isAdmin, fn ($query) => $query->whereHas('quiz', function ($quizQuery) use ($teacher) {
                        $pairs = $teacher?->teachingPairs() ?? [];

                        if ($pairs === []) {
                            $quizQuery->whereRaw('1 = 0');

                            return;
                        }

                        $quizQuery->where(function ($where) use ($pairs) {
                            foreach ($pairs as $pair) {
                                $where->orWhere(fn ($pairWhere) => $pairWhere
                                    ->where('school_class_id', $pair['school_class_id'])
                                    ->where('subject_id', $pair['subject_id']));
                            }
                        });
                    }))
                    ->count()
                : 0,

            // Materials have no pending state today — if they ever gain a
            // draft/publish status, this badge lights up via the same mechanism.
            'materials' => 0,

            // Exams in progress need their results entered before completion.
            // Scoped to the same classes as the Exams screen.
            'exams' => $user->can('exams.manage')
                ? (int) Exam::query()
                    ->where('status', 'in_progress')
                    ->when(! $isAdmin, fn ($query) => $query->whereIn('school_class_id', self::teacherClassIds($teacher)))
                    ->count()
                : 0,
        ];
    }

    /**
     * Class ids the teacher manages exams for — mirrors ExamController::baseQuery().
     *
     * @return array<int, int>
     */
    private static function teacherClassIds(?Teacher $teacher): array
    {
        if (! $teacher) {
            return [0];
        }

        return ClassSubject::query()
            ->where('teacher_id', $teacher->id)
            ->pluck('school_class_id')
            ->all() ?: [0];
    }
}
