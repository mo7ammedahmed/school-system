import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Link } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { QuizQuestionType, QuizScorePolicy } from '@/types';

interface AnalyticsProps {
    quiz: {
        id: number;
        title: string;
        subject_name?: string;
        class_name?: string;
        total_points: number;
        questions_count: number;
        max_attempts?: number | null;
        score_policy: QuizScorePolicy;
    };
    summary: {
        enrolled: number;
        took: number;
        completion_rate: number;
        average_percent: number | null;
        total_attempts: number;
        avg_attempts: number;
        at_risk_count: number;
        at_risk_threshold: number;
    };
    difficulty: {
        id: number;
        question_text: string;
        question_type: QuizQuestionType;
        points: number;
        attempted_count: number;
        correct_count: number;
        correct_percent: number | null;
    }[];
    students: {
        student_id: number;
        name: string;
        student_number?: string | null;
        score: number;
        percent: number;
        attempts_count: number;
        status: string;
        at_risk: boolean;
    }[];
}

const typeBadge: Record<QuizQuestionType, string> = {
    mcq: 'bg-blue-100 text-blue-700',
    true_false: 'bg-purple-100 text-purple-700',
    short_answer: 'bg-orange-100 text-orange-700',
};

function difficultyTier(percent: number | null): { label: string; badge: string; bar: string } {
    if (percent === null) {
        return { label: 'Awaiting grades', badge: 'bg-gray-100 text-gray-500', bar: 'bg-gray-300' };
    }
    if (percent >= 80) {
        return { label: 'Easy', badge: 'bg-green-100 text-green-700', bar: 'bg-green-500' };
    }
    if (percent >= 50) {
        return { label: 'Moderate', badge: 'bg-yellow-100 text-yellow-700', bar: 'bg-yellow-500' };
    }
    return { label: 'Hard', badge: 'bg-red-100 text-red-700', bar: 'bg-red-500' };
}

export default function Analytics({ quiz, summary, difficulty, students }: AnalyticsProps) {
    const cards = [
        {
            label: 'Class average',
            value: summary.average_percent !== null ? `${summary.average_percent}%` : '—',
            hint: `of ${quiz.total_points} points total`,
        },
        {
            label: 'Participation',
            value: summary.enrolled > 0 ? `${summary.completion_rate}%` : '—',
            hint: `${summary.took} of ${summary.enrolled} students took it`,
        },
        {
            label: 'Attempts',
            value: String(summary.total_attempts),
            hint: `${summary.avg_attempts} per student`,
        },
        {
            label: 'At risk',
            value: String(summary.at_risk_count),
            hint: `below ${summary.at_risk_threshold}%`,
        },
    ];

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Analytics
                </h2>
            }
        >
            <Head title="Analytics" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h3 className="text-lg font-semibold text-gray-900">{quiz.title}</h3>
                            <p className="text-sm text-gray-500">
                                {quiz.subject_name ?? '—'} · {quiz.class_name ?? '—'}
                                <span className="ms-2 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700">
                                    {quiz.score_policy === 'best' ? 'best attempt counts' : 'last attempt counts'}
                                </span>
                                {quiz.max_attempts != null && (
                                    <span className="ms-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                                        {quiz.max_attempts} attempts max
                                    </span>
                                )}
                            </p>
                        </div>
                        <Link
                            href={route('quizzes.attempts', quiz.id)}
                            className="text-sm font-medium text-indigo-600 hover:text-indigo-500"
                        >
                            ← View attempts
                        </Link>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {cards.map((card) => (
                            <div key={card.label} className="rounded-lg bg-white p-5 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wider text-gray-400">{card.label}</p>
                                <p className="mt-1 text-2xl font-bold text-gray-900">{card.value}</p>
                                <p className="mt-0.5 text-xs text-gray-500">{card.hint}</p>
                            </div>
                        ))}
                    </div>

                    <div className="mt-6 overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-200 px-6 py-4">
                            <h3 className="text-base font-semibold text-gray-900">Question difficulty</h3>
                            <p className="text-xs text-gray-500">
                                Percentage of students who answered correctly (short answers count once graded).
                            </p>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Question</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Type</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Correct</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Difficulty</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {difficulty.map((q) => {
                                    const tier = difficultyTier(q.correct_percent);

                                    return (
                                        <tr key={q.id}>
                                            <td className="max-w-md px-6 py-4">
                                                <p className="truncate text-sm text-gray-900">{q.question_text}</p>
                                                <p className="text-xs text-gray-400">{q.points} pts</p>
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4">
                                                <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${typeBadge[q.question_type]}`}>
                                                    {q.question_type.replace('_', ' ')}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                                {q.correct_percent !== null ? `${q.correct_count} / ${q.attempted_count}` : '—'}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4">
                                                <div className="flex items-center gap-3">
                                                    <div className="h-2 w-32 overflow-hidden rounded-full bg-gray-100">
                                                        <div
                                                            className={`h-full rounded-full ${tier.bar}`}
                                                            style={{ width: `${q.correct_percent ?? 0}%` }}
                                                        />
                                                    </div>
                                                    <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${tier.badge}`}>
                                                        {tier.label}
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {difficulty.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-6 py-10 text-center text-sm text-gray-500">
                                            This quiz has no questions.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="mt-6 overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-200 px-6 py-4">
                            <h3 className="text-base font-semibold text-gray-900">Student performance</h3>
                            <p className="text-xs text-gray-500">
                                Every student who completed the quiz, weakest first. Red rows score below the {summary.at_risk_threshold}% threshold.
                            </p>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Student</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Score</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Percent</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Attempts</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {students.map((row) => (
                                    <tr key={row.student_id} className={row.at_risk ? 'bg-red-50/50' : ''}>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <p className="text-sm font-medium text-gray-900">{row.name}</p>
                                            {row.student_number && (
                                                <p className="text-xs text-gray-400">{row.student_number}</p>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{row.score}</td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            <span className={`font-semibold ${row.at_risk ? 'text-red-600' : 'text-gray-900'}`}>
                                                {row.percent}%
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{row.attempts_count}</td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${row.status === 'graded' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'}`}>
                                                {row.status}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                                {students.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-6 py-10 text-center text-sm text-gray-500">
                                            No students have completed this quiz yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
