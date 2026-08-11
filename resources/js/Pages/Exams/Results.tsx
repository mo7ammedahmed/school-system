import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Exam } from '@/types';

interface ResultRow {
    student_id: number;
    score: string;
    max_score: string;
    remark: string;
}

interface StudentRow {
    student_id: number;
    student_number: string;
    student_name: string;
    result: {
        id: number;
        score: number;
        max_score: number;
        remark?: string | null;
        graded_at?: string | null;
    } | null;
}

interface ResultsProps {
    exam: Exam & { can_manage: boolean };
    students: StudentRow[];
    entry_locked: boolean;
}

const TYPE_META: Record<string, { label: string; chip: string }> = {
    midterm: { label: 'Midterm', chip: 'bg-indigo-100 text-indigo-700' },
    final: { label: 'Final', chip: 'bg-rose-100 text-rose-700' },
    quiz: { label: 'Quiz', chip: 'bg-amber-100 text-amber-700' },
};

const STATUS_META: Record<string, { label: string; chip: string }> = {
    scheduled: { label: 'Scheduled', chip: 'bg-gray-100 text-gray-600' },
    in_progress: { label: 'In progress', chip: 'bg-amber-100 text-amber-700' },
    completed: { label: 'Completed', chip: 'bg-emerald-100 text-emerald-700' },
};

export default function Results({ exam, students, entry_locked }: ResultsProps) {
    const { data, setData, post, processing, errors } = useForm<{ results: ResultRow[] }>({
        results: students.map((s) => ({
            student_id: s.student_id,
            score: s.result ? String(s.result.score) : '',
            max_score: s.result ? String(s.result.max_score) : String(exam.max_score ?? 100),
            remark: s.result?.remark ?? '',
        })),
    });

    const fmtDate = (value?: string | null) => {
        if (!value) return '—';
        const [y, m, d] = value.slice(0, 10).split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-GB', {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
        });
    };

    const fmtTime = (value?: string | null) => value?.slice(0, 5) ?? null;

    const changeStatus = (status: string) => {
        router.post(route('exams.status', exam.id), { status }, { preserveScroll: true });
    };

    const statusAction: { label: string; to: string } | null =
        exam.status === 'scheduled'
            ? { label: 'Start exam', to: 'in_progress' }
            : exam.status === 'in_progress'
              ? { label: 'Mark complete', to: 'completed' }
              : exam.status === 'completed'
                ? { label: 'Reopen', to: 'in_progress' }
                : null;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('exams.results.store', exam.id), { preserveScroll: true });
    };

    const removeResult = (student: StudentRow) => {
        if (!student.result) return;
        if (confirm(`Remove the result for ${student.student_name}?`)) {
            router.delete(route('exam-results.destroy', student.result.id), {
                preserveScroll: true,
            });
        }
    };

    const entered = data.results.filter((r) => r.score !== '').length;

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Exam Results
                </h2>
            }
        >
            <Head title="Exam Results" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl space-y-6 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <Link
                        href={route('exams.index')}
                        className="inline-flex items-center gap-1 text-sm text-gray-500 transition hover:text-gray-700"
                    >
                        ← Back to the calendar
                    </Link>

                    <div className="overflow-hidden rounded-lg bg-white shadow-sm">
                        <div className="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 px-6 py-5">
                            <div>
                                <div className="flex items-center gap-2">
                                    <h3 className="text-lg font-semibold text-gray-900">
                                        {exam.title}
                                    </h3>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                                            TYPE_META[exam.exam_type]?.chip ??
                                            'bg-gray-100 text-gray-600'
                                        }`}
                                    >
                                        {TYPE_META[exam.exam_type]?.label ?? exam.exam_type}
                                    </span>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                                            STATUS_META[exam.status ?? 'scheduled']?.chip ??
                                            'bg-gray-100 text-gray-600'
                                        }`}
                                    >
                                        {STATUS_META[exam.status ?? 'scheduled']?.label ??
                                            exam.status}
                                    </span>
                                </div>
                                <p className="mt-1 text-sm text-gray-500">
                                    {exam.subject_name} · {exam.class_name} ·{' '}
                                    {fmtDate(exam.exam_date)}
                                    {fmtTime(exam.start_time) &&
                                        ` · ${fmtTime(exam.start_time)}${
                                            fmtTime(exam.end_time)
                                                ? ` – ${fmtTime(exam.end_time)}`
                                                : ''
                                        }`}
                                    {exam.room ? ` · ${exam.room}` : ''}
                                </p>
                                <p className="mt-0.5 text-xs text-gray-400">
                                    Each exam is worth {exam.max_score} points by default —
                                    adjust per student below if needed.
                                </p>
                            </div>
                            {statusAction && (
                                <button
                                    type="button"
                                    onClick={() => changeStatus(statusAction.to)}
                                    className="rounded-md border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                                >
                                    {statusAction.label}
                                </button>
                            )}
                        </div>

                        {entry_locked ? (
                            <p className="px-6 py-10 text-center text-sm text-gray-500">
                                Results open once the exam{' '}
                                <span className="font-medium">starts</span> — mark it{' '}
                                <span className="font-medium">in progress</span> (or{' '}
                                <span className="font-medium">completed</span>) first.
                            </p>
                        ) : (
                            <form onSubmit={submit}>
                                <div className="overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200">
                                        <thead className="bg-gray-50">
                                            <tr>
                                                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                    Student
                                                </th>
                                                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                    Score
                                                </th>
                                                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                    Out of
                                                </th>
                                                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                    Remark
                                                </th>
                                                <th className="px-4 py-3" />
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100 bg-white">
                                            {data.results.map((row, index) => (
                                                <tr
                                                    key={row.student_id}
                                                    className="transition hover:bg-gray-50"
                                                >
                                                    <td className="px-6 py-3">
                                                        <p className="text-sm font-medium text-gray-900">
                                                            {students[index].student_name}
                                                        </p>
                                                        <p className="text-xs text-gray-400">
                                                            {students[index].student_number}
                                                        </p>
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <input
                                                            type="number"
                                                            min="0"
                                                            step="0.5"
                                                            value={row.score}
                                                            onChange={(e) =>
                                                                setData(
                                                                    `results.${index}.score`,
                                                                    e.target.value,
                                                                )
                                                            }
                                                            placeholder="—"
                                                            className="w-24 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                        />
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <input
                                                            type="number"
                                                            min="0.01"
                                                            step="0.5"
                                                            value={row.max_score}
                                                            onChange={(e) =>
                                                                setData(
                                                                    `results.${index}.max_score`,
                                                                    e.target.value,
                                                                )
                                                            }
                                                            className="w-24 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                        />
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <input
                                                            type="text"
                                                            value={row.remark}
                                                            onChange={(e) =>
                                                                setData(
                                                                    `results.${index}.remark`,
                                                                    e.target.value,
                                                                )
                                                            }
                                                            placeholder="Optional"
                                                            className="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                        />
                                                    </td>
                                                    <td className="px-4 py-3 text-right">
                                                        {students[index].result && (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    removeResult(
                                                                        students[index],
                                                                    )
                                                                }
                                                                className="text-xs font-medium text-red-600 transition hover:text-red-500"
                                                            >
                                                                Remove
                                                            </button>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                                    <p className="text-xs text-gray-500">
                                        {entered === 0
                                            ? 'Blank rows are skipped.'
                                            : `${entered} of ${data.results.length} students scored.`}
                                    </p>
                                    <PrimaryButton disabled={processing}>
                                        Save results
                                    </PrimaryButton>
                                </div>
                            </form>
                        )}
                    </div>

                    {Object.keys(errors).length > 0 && (
                        <div className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                            {Object.values(errors)[0]}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
