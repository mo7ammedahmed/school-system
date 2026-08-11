import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Link } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { QuizAttemptDetail } from '@/types';

interface ResultProps {
    attempt: QuizAttemptDetail;
}

export default function Result({ attempt }: ResultProps) {
    const graded = attempt.status === 'graded';
    const score = attempt.score !== null ? Number(attempt.score) : null;

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Quiz Result
                </h2>
            }
        >
            <Head title="Quiz Result" />

            <div className="py-12">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <div className="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h3 className="text-lg font-semibold text-gray-900">{attempt.quiz.title}</h3>
                                <p className="mt-0.5 text-sm text-gray-500">
                                    {attempt.quiz.subject_name} · {attempt.quiz.class_name}
                                </p>
                            </div>
                            {attempt.status === 'in_progress' && (
                                <Link
                                    href={route('quizzes.take', attempt.quiz.id)}
                                    className="inline-flex rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-500"
                                >
                                    Resume attempt
                                </Link>
                            )}
                        </div>

                        <div className="mt-5 rounded-lg bg-gray-50 p-5 text-center">
                            {graded && score !== null ? (
                                <>
                                    <p className="text-4xl font-bold text-indigo-600 tabular-nums">
                                        {score} <span className="text-lg font-medium text-gray-400">/ {attempt.total_points}</span>
                                    </p>
                                    <p className="mt-1 text-sm text-gray-500">
                                        {Math.round((score / attempt.total_points) * 100)}% — {score >= attempt.total_points / 2 ? 'Nice work!' : 'Keep practicing!'}
                                    </p>
                                </>
                            ) : (
                                <>
                                    <p className="text-lg font-semibold text-yellow-600">Awaiting grading</p>
                                    <p className="mt-1 text-sm text-gray-500">
                                        Your teacher is reviewing the short answers.
                                    </p>
                                </>
                            )}
                            <span className="mt-2 inline-flex rounded-full bg-gray-200 px-3 py-1 text-xs font-medium capitalize text-gray-700">
                                {attempt.status.replace('_', ' ')}
                            </span>
                        </div>
                    </div>

                    <div className="mt-6 space-y-3">
                        {attempt.answers.map((answer, index) => {
                            const isAuto = answer.question_type !== 'short_answer';

                            return (
                                <div key={answer.question_id} className="rounded-lg bg-white p-5 shadow-sm">
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="text-sm font-semibold text-gray-900">
                                            <span className="me-2 text-gray-400">Q{index + 1}.</span>
                                            {answer.question_text}
                                        </p>
                                        <span className="shrink-0 text-xs font-medium text-gray-400">
                                            {answer.points} pts
                                        </span>
                                    </div>

                                    <div className="mt-3 space-y-1.5 text-sm">
                                        {isAuto ? (
                                            <>
                                                <p className="text-gray-700">
                                                    Your answer:{' '}
                                                    <span className={`font-medium ${answer.is_correct ? 'text-green-600' : 'text-red-600'}`}>
                                                        {answer.chosen_option ?? '(not answered)'}
                                                    </span>
                                                </p>
                                                {answer.points_earned !== null && (
                                                    <p className="text-gray-500">
                                                        Points: <span className="font-medium tabular-nums">{answer.points_earned}</span>
                                                    </p>
                                                )}
                                            </>
                                        ) : (
                                            <>
                                                <p className="text-gray-700">
                                                    Your answer: <span className="font-medium">{answer.answer_text || '(blank)'}</span>
                                                </p>
                                                {answer.points_earned !== null ? (
                                                    <p className="text-gray-500">
                                                        Points: <span className="font-medium tabular-nums">{answer.points_earned}</span>
                                                    </p>
                                                ) : (
                                                    <p className="text-xs text-yellow-600">Awaiting teacher review</p>
                                                )}
                                            </>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
