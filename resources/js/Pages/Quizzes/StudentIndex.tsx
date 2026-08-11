import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import { Link } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { PaginatedData, Quiz } from '@/types';

interface StudentIndexProps {
    quizzes: PaginatedData<Quiz>;
    student: { id: number; full_name: string } | null;
}

function AttemptButton({ quiz }: { quiz: Quiz }) {
    // An in-progress attempt always wins: the student must finish it.
    if (quiz.in_progress_attempt_id) {
        return (
            <Link
                href={route('quizzes.take', quiz.id)}
                className="inline-flex rounded-md bg-yellow-500 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-yellow-400"
            >
                Resume
            </Link>
        );
    }

    // A finished attempt is the primary action: view the result.
    if (quiz.result_attempt_id) {
        return (
            <Link
                href={route('attempts.show', quiz.result_attempt_id)}
                className="inline-flex rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-gray-700"
            >
                {quiz.policy_score != null ? `Score: ${quiz.policy_score}` : 'View Result'}
            </Link>
        );
    }

    // Attempt limit reached and nothing to show.
    if (quiz.max_attempts_reached) {
        return (
            <span className="inline-flex cursor-not-allowed rounded-md bg-gray-100 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-400">
                No attempts left
            </span>
        );
    }

    return (
        <Link
            href={route('quizzes.take', quiz.id)}
            className="inline-flex rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-500"
        >
            Take Quiz
        </Link>
    );
}

function policyLabel(quiz: Quiz): string {
    return quiz.score_policy === 'best' ? 'Best score' : 'Score';
}

export default function StudentIndex({ quizzes }: StudentIndexProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    My Quizzes
                </h2>
            }
        >
            <Head title="My Quizzes" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <FlashMessage />
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        {quizzes.data.map((quiz) => {
                            const attemptsUsed = quiz.my_attempts_count ?? 0;
                            const max = quiz.max_attempts;
                            const exhausted = quiz.max_attempts_reached ?? false;

                            return (
                                <div key={quiz.id} className="flex flex-col rounded-lg bg-white p-5 shadow-sm">
                                    <div className="flex items-start justify-between gap-3">
                                        <h3 className="text-base font-semibold text-gray-900">{quiz.title}</h3>
                                        <span className="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                                            {quiz.subject?.name}
                                        </span>
                                    </div>
                                    {quiz.description && (
                                        <p className="mt-1 line-clamp-2 text-sm text-gray-500">{quiz.description}</p>
                                    )}
                                    <dl className="mt-4 space-y-1 text-xs text-gray-500">
                                        <div className="flex justify-between">
                                            <dt>Class</dt>
                                            <dd className="font-medium text-gray-700">{quiz.school_class?.name}</dd>
                                        </div>
                                        <div className="flex justify-between">
                                            <dt>Questions</dt>
                                            <dd className="font-medium text-gray-700">{quiz.questions_count ?? 0}</dd>
                                        </div>
                                        {quiz.duration_minutes && (
                                            <div className="flex justify-between">
                                                <dt>Time limit</dt>
                                                <dd className="font-medium text-gray-700">{quiz.duration_minutes} minutes</dd>
                                            </div>
                                        )}
                                        {max != null && (
                                            <div className="flex justify-between">
                                                <dt>Attempts</dt>
                                                <dd className={`font-medium ${exhausted ? 'text-red-600' : 'text-gray-700'}`}>
                                                    {attemptsUsed} / {max} used
                                                </dd>
                                            </div>
                                        )}
                                        {quiz.policy_score != null && (
                                            <div className="flex justify-between border-t border-gray-100 pt-1.5">
                                                <dt>{policyLabel(quiz)}</dt>
                                                <dd className="font-medium text-green-600">{quiz.policy_score}</dd>
                                            </div>
                                        )}
                                    </dl>
                                    <div className="mt-5">
                                        <AttemptButton quiz={quiz} />
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    {quizzes.data.length === 0 && (
                        <div className="rounded-lg bg-white p-10 text-center shadow-sm">
                            <p className="text-sm text-gray-500">No quizzes published for your classes yet.</p>
                        </div>
                    )}

                    <div className="mt-6">
                        <Pagination links={quizzes.links} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
