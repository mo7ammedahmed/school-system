import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PrimaryButton from '@/Components/PrimaryButton';
import { router } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { QuizQuestionType } from '@/types';

interface TakeQuestion {
    id: number;
    question_type: QuizQuestionType;
    question_text: string;
    points: string;
    options: { id: number; option_text: string }[];
}

interface TakeProps {
    quiz: {
        id: number;
        title: string;
        description?: string | null;
        duration_minutes?: number | null;
        total_points: number;
        max_attempts?: number | null;
        attempt_number?: number;
    };
    attempt: { id: number; started_at: string };
    questions: TakeQuestion[];
}

interface DraftAnswer {
    question_id: number;
    option_id: number | null;
    answer_text: string | null;
}

function formatTime(totalSeconds: number): string {
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;
    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
}

export default function Take({ quiz, attempt, questions }: TakeProps) {
    const [answers, setAnswers] = useState<DraftAnswer[]>(
        questions.map((q) => ({ question_id: q.id, option_id: null, answer_text: null })),
    );
    const [submitting, setSubmitting] = useState(false);
    const submittedRef = useRef(false);

    const timeLimitSeconds = useMemo(() => {
        if (!quiz.duration_minutes) return null;
        const started = new Date(attempt.started_at).getTime();
        const end = started + quiz.duration_minutes * 60 * 1000;
        return Math.max(0, Math.floor((end - Date.now()) / 1000));
    }, [attempt.started_at, quiz.duration_minutes]);

    const [secondsLeft, setSecondsLeft] = useState<number | null>(timeLimitSeconds);

    useEffect(() => {
        if (secondsLeft === null || secondsLeft < 0) return;
        const timer = setInterval(() => setSecondsLeft((s) => (s === null ? s : s - 1)), 1000);
        return () => clearInterval(timer);
    }, [secondsLeft === null]);

    const submitQuiz = () => {
        if (submittedRef.current) return;
        submittedRef.current = true;
        setSubmitting(true);

        router.post(
            route('quizzes.submit', { quiz: quiz.id, attempt: attempt.id }),
            {
                answers: answers.map((a) => ({
                    question_id: a.question_id,
                    option_id: a.option_id,
                    answer_text: a.answer_text,
                })),
            },
            { preserveScroll: true },
        );
    };

    useEffect(() => {
        if (secondsLeft === 0 && !submitting) {
            submitQuiz();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [secondsLeft]);

    const setOption = (questionId: number, optionId: number) => {
        setAnswers((prev) => prev.map((a) => (a.question_id === questionId ? { ...a, option_id: optionId } : a)));
    };

    const setText = (questionId: number, text: string) => {
        setAnswers((prev) => prev.map((a) => (a.question_id === questionId ? { ...a, answer_text: text } : a)));
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">{quiz.title}</h2>
                    <span className="flex items-center gap-2">
                        {quiz.max_attempts != null && quiz.attempt_number != null && (
                            <span className="inline-flex items-center gap-2 rounded-full bg-gray-100 px-4 py-1.5 text-sm font-semibold text-gray-600">
                                Attempt {quiz.attempt_number} of {quiz.max_attempts}
                            </span>
                        )}
                    </span>
                    {secondsLeft !== null && secondsLeft >= 0 && (
                        <span
                            className={`inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-semibold tabular-nums ${
                                secondsLeft <= 60 ? 'bg-red-100 text-red-700' : 'bg-indigo-100 text-indigo-700'
                            }`}
                        >
                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {formatTime(secondsLeft)}
                        </span>
                    )}
                </div>
            }
        >
            <Head title={quiz.title} />

            <div className="py-12">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    {quiz.description && (
                        <p className="mb-6 text-sm text-gray-600">{quiz.description}</p>
                    )}

                    <div className="space-y-4">
                        {questions.map((question, index) => {
                            const answer = answers.find((a) => a.question_id === question.id);

                            return (
                                <div key={question.id} className="rounded-lg bg-white p-5 shadow-sm">
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="text-sm font-semibold text-gray-900">
                                            <span className="me-2 text-gray-400">Q{index + 1}.</span>
                                            {question.question_text}
                                        </p>
                                        <span className="shrink-0 text-xs font-medium text-gray-400">
                                            {question.points} pts
                                        </span>
                                    </div>

                                    {question.question_type === 'short_answer' ? (
                                        <textarea
                                            value={answer?.answer_text ?? ''}
                                            onChange={(e) => setText(question.id, e.target.value)}
                                            rows={3}
                                            placeholder="Type your answer…"
                                            className="mt-3 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        />
                                    ) : (
                                        <div className="mt-3 space-y-2">
                                            {question.options.map((option) => (
                                                <label
                                                    key={option.id}
                                                    className="flex cursor-pointer items-center gap-3 rounded-md border border-gray-200 px-3 py-2.5 transition hover:border-indigo-300 hover:bg-indigo-50/50"
                                                >
                                                    <input
                                                        type="radio"
                                                        name={`question-${question.id}`}
                                                        checked={answer?.option_id === option.id}
                                                        onChange={() => setOption(question.id, option.id)}
                                                        className="h-4 w-4 rounded-full border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                    />
                                                    <span className="text-sm text-gray-800">{option.option_text}</span>
                                                </label>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    <div className="mt-6 flex items-center justify-between">
                        <p className="text-xs text-gray-400">
                            {questions.length} questions · {quiz.total_points} points total
                        </p>
                        <PrimaryButton onClick={submitQuiz} disabled={submitting}>
                            {submitting ? 'Submitting…' : 'Submit quiz'}
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
