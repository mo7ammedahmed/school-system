import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import { Link, useForm } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { QuizAnswerDetail } from '@/types';

interface ReviewProps {
    attempt: {
        id: number;
        status: string;
        score?: string | null;
        student_name: string;
        student_number?: string | null;
        submitted_at?: string | null;
        quiz_id: number;
        quiz_title: string;
    };
    answers: QuizAnswerDetail[];
    total_points: number;
}

export default function Review({ attempt, answers, total_points }: ReviewProps) {
    const pendingCount = answers.filter((a) => a.question_type === 'short_answer' && !a.graded).length;

    const initialGrades = Object.fromEntries(
        answers
            .filter((a) => a.question_type === 'short_answer')
            .map((a) => [a.question_id, { points: a.points_earned !== null ? String(Number(a.points_earned)) : '' }]),
    );

    const { data, setData, post, processing } = useForm<{ grades: Record<string, { points: string }> }>({
        grades: initialGrades,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('attempts.grade', attempt.id));
    };

    const score = attempt.score !== null ? Number(attempt.score) : null;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Review Attempt</h2>
                    <p className="text-sm text-gray-500">
                        {attempt.quiz_title} · {attempt.student_name}
                        {attempt.student_number ? ` (${attempt.student_number})` : ''}
                    </p>
                </div>
            }
        >
            <Head title="Review Attempt" />

            <div className="py-12">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <span className={`inline-flex rounded-full px-2 py-1 text-xs font-medium capitalize ${
                                    attempt.status === 'graded' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700'
                                }`}>
                                    {attempt.status.replace('_', ' ')}
                                </span>
                                {attempt.submitted_at && (
                                    <span className="text-xs text-gray-400">
                                        Submitted {new Date(attempt.submitted_at).toLocaleString()}
                                    </span>
                                )}
                            </div>
                            <p className="text-sm text-gray-600">
                                Score:{' '}
                                <span className="font-semibold text-indigo-600 tabular-nums">
                                    {score !== null ? `${score} / ${total_points}` : '—'}
                                </span>
                            </p>
                        </div>

                        {pendingCount > 0 && (
                            <p className="mt-3 rounded-md bg-yellow-50 px-3 py-2 text-xs text-yellow-700">
                                {pendingCount} short answer(s) still need grading.
                            </p>
                        )}
                    </div>

                    <form onSubmit={submit} className="mt-6 space-y-3">
                        {answers.map((answer, index) => (
                            <div key={answer.question_id} className="rounded-lg bg-white p-5 shadow-sm">
                                <div className="flex items-start justify-between gap-3">
                                    <p className="text-sm font-semibold text-gray-900">
                                        <span className="me-2 text-gray-400">Q{index + 1}.</span>
                                        {answer.question_text}
                                        <span className="ms-2 text-xs font-normal text-gray-400">
                                            ({answer.question_type.replace('_', ' ')})
                                        </span>
                                    </p>
                                    <span className="shrink-0 text-xs font-medium text-gray-400">{answer.points} pts</span>
                                </div>

                                {answer.question_type === 'short_answer' ? (
                                    <div className="mt-3">
                                        <div className="rounded-md bg-gray-50 p-3 text-sm text-gray-800">
                                            {answer.answer_text || <span className="italic text-gray-400">No answer given</span>}
                                        </div>
                                        <div className="mt-3 flex items-center gap-2">
                                            <label
                                                htmlFor={`grade-${answer.question_id}`}
                                                className="text-xs font-medium text-gray-600"
                                            >
                                                Award points (max {answer.points}):
                                            </label>
                                            <input
                                                id={`grade-${answer.question_id}`}
                                                type="number"
                                                min={0}
                                                max={Number(answer.points)}
                                                step={0.5}
                                                value={data.grades[answer.question_id]?.points ?? ''}
                                                onChange={(e) =>
                                                    setData('grades', {
                                                        ...data.grades,
                                                        [answer.question_id]: { points: e.target.value },
                                                    })
                                                }
                                                className="w-24 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            />
                                            {answer.graded && <span className="text-xs text-green-600">Graded ✓</span>}
                                        </div>
                                    </div>
                                ) : (
                                    <div className="mt-3 space-y-1.5 text-sm">
                                        <p className="text-gray-700">
                                            Student:{' '}
                                            <span className={`font-medium ${answer.is_correct ? 'text-green-600' : 'text-red-600'}`}>
                                                {answer.chosen_option ?? '(not answered)'}
                                            </span>
                                        </p>
                                        {answer.correct_option && !answer.is_correct && (
                                            <p className="text-gray-500">
                                                Correct: <span className="font-medium text-green-600">{answer.correct_option}</span>
                                            </p>
                                        )}
                                        <p className="text-gray-500">
                                            Points: <span className="font-medium tabular-nums">{answer.points_earned}</span>
                                        </p>
                                    </div>
                                )}
                            </div>
                        ))}

                        <div className="flex items-center gap-4 pt-2">
                            <PrimaryButton disabled={processing || pendingCount === 0}>
                                {processing ? 'Saving…' : pendingCount > 0 ? 'Submit grades' : 'Re-save grades'}
                            </PrimaryButton>
                            <Link
                                href={route('quizzes.attempts', attempt.quiz_id)}
                                className="text-sm font-medium text-gray-600 hover:text-gray-500"
                            >
                                Back to attempts
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
