import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import { Link } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { PaginatedData } from '@/types';

interface AttemptRow {
    id: number;
    status: 'in_progress' | 'submitted' | 'graded';
    score?: string | null;
    submitted_at?: string | null;
    student?: { id: number; first_name: string; last_name: string; student_number: string } | null;
}

interface AttemptsProps {
    quiz: { id: number; title: string };
    attempts: PaginatedData<AttemptRow>;
}

const statusBadge: Record<string, string> = {
    in_progress: 'bg-yellow-100 text-yellow-700',
    submitted: 'bg-blue-100 text-blue-700',
    graded: 'bg-green-100 text-green-700',
};

export default function Attempts({ quiz, attempts }: AttemptsProps) {
    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Attempts</h2>
                    <p className="text-sm text-gray-500">{quiz.title}</p>
                </div>
            }
        >
            <Head title="Attempts" />

            <div className="py-12">
                <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Student</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Score</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Submitted</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Review</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {attempts.data.map((attempt) => (
                                    <tr key={attempt.id}>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                            {attempt.student?.first_name} {attempt.student?.last_name}
                                            <span className="block text-xs text-gray-400">{attempt.student?.student_number}</span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${statusBadge[attempt.status]}`}>
                                                {attempt.status.replace('_', ' ')}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                            {attempt.score ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {attempt.submitted_at ? new Date(attempt.submitted_at).toLocaleString() : '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <Link
                                                href={route('attempts.review', attempt.id)}
                                                className="font-medium text-indigo-600 hover:text-indigo-500"
                                            >
                                                Review
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                                {attempts.data.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-6 py-10 text-center text-sm text-gray-500">
                                            No submitted attempts yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={attempts.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
