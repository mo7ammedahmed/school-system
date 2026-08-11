import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import { Link, router } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { PaginatedData, Quiz } from '@/types';

interface IndexProps {
    quizzes: PaginatedData<Quiz>;
    filters: { status: string; school_class_id: string; subject_id: string };
    classes: { id: number; name: string }[];
    subjects: { id: number; name: string }[];
}

function Option({ value, label }: { value: string; label: string }) {
    return <option value={value}>{label}</option>;
}

export default function Index({ quizzes, filters, classes, subjects }: IndexProps) {
    const applyFilter = (key: 'status' | 'school_class_id' | 'subject_id', value: string) => {
        router.get(route('quizzes.index'), { [key]: value }, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Quizzes
                </h2>
            }
        >
            <Head title="Quizzes" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-4 flex flex-wrap items-end gap-4">
                        <div>
                            <label htmlFor="status" className="block text-sm font-medium text-gray-700">
                                Status
                            </label>
                            <select
                                id="status"
                                value={filters.status ?? ''}
                                onChange={(e) => applyFilter('status', e.target.value)}
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All statuses</option>
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                            </select>
                        </div>
                        <div>
                            <label htmlFor="quiz-class" className="block text-sm font-medium text-gray-700">
                                Class
                            </label>
                            <select
                                id="quiz-class"
                                value={filters.school_class_id ?? ''}
                                onChange={(e) => applyFilter('school_class_id', e.target.value)}
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All classes</option>
                                {classes.map((c) => (
                                    <Option key={c.id} value={String(c.id)} label={c.name} />
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="quiz-subject" className="block text-sm font-medium text-gray-700">
                                Subject
                            </label>
                            <select
                                id="quiz-subject"
                                value={filters.subject_id ?? ''}
                                onChange={(e) => applyFilter('subject_id', e.target.value)}
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All subjects</option>
                                {subjects.map((s) => (
                                    <Option key={s.id} value={String(s.id)} label={s.name} />
                                ))}
                            </select>
                        </div>
                        <Link
                            href={route('quizzes.create')}
                            className="ml-auto inline-flex items-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            New Quiz
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Quiz</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Class / Subject</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Duration</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Questions</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Attempts</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {quizzes.data.map((quiz) => (
                                    <tr key={quiz.id}>
                                        <td className="px-6 py-4">
                                            <p className="text-sm font-medium text-gray-900">{quiz.title}</p>
                                            {quiz.description && (
                                                <p className="mt-0.5 max-w-md truncate text-xs text-gray-500">{quiz.description}</p>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {quiz.school_class?.name ?? '—'}
                                            <span className="block text-xs text-gray-400">{quiz.subject?.name ?? ''}</span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${quiz.status === 'published' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'}`}>
                                                {quiz.status}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {quiz.duration_minutes ? `${quiz.duration_minutes} min` : '—'}
                                            <span className="block text-xs text-gray-400">
                                                {quiz.score_policy === 'best' ? 'best score' : 'last attempt'}
                                                {quiz.max_attempts ? ` · ${quiz.max_attempts} max` : ' · unlimited'}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{quiz.questions_count ?? 0}</td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">{quiz.attempts_count ?? 0}</td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <span className="inline-flex items-center gap-3">
                                                <Link href={route('quizzes.edit', quiz.id)} className="font-medium text-gray-600 hover:text-gray-500">
                                                    Edit
                                                </Link>
                                                <Link href={route('quizzes.attempts', quiz.id)} className="font-medium text-indigo-600 hover:text-indigo-500">
                                                    Attempts
                                                </Link>
                                                <Link href={route('quizzes.analytics', quiz.id)} className="font-medium text-emerald-600 hover:text-emerald-500">
                                                    Analytics
                                                </Link>
                                                <button
                                                    onClick={() => {
                                                        if (confirm(`Delete quiz "${quiz.title}"? All attempts are removed too.`)) {
                                                            router.delete(route('quizzes.destroy', quiz.id));
                                                        }
                                                    }}
                                                    className="font-medium text-red-600 hover:text-red-500"
                                                >
                                                    Delete
                                                </button>
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                                {quizzes.data.length === 0 && (
                                    <tr>
                                        <td colSpan={7} className="px-6 py-10 text-center text-sm text-gray-500">
                                            No quizzes yet. Create your first quiz.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={quizzes.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
