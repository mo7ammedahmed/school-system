import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, router, useForm } from '@inertiajs/react';
import { Exam } from '@/types';

interface CourseOption {
    id: number;
    school_class_id: number;
    subject_id: number;
    class_name: string;
    subject_name: string;
}

interface ExamRow extends Exam {
    can_delete: boolean;
}

interface IndexProps {
    classes: { id: number; name: string }[];
    semesters: { id: number; name: string; is_active: boolean }[];
    course_options: CourseOption[];
    filters: { school_class_id: string; semester_id: string };
    exams: ExamRow[];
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

export default function Index({
    classes,
    semesters,
    course_options,
    filters,
    exams,
}: IndexProps) {
    const { data, setData, post, processing, errors } = useForm<{
        school_class_id: string;
        semester_id: string;
        class_subject_id: string;
        title: string;
        exam_type: string;
        exam_date: string;
        start_time: string;
        end_time: string;
        room: string;
        notes: string;
        max_score: string;
    }>({
        school_class_id: filters.school_class_id,
        semester_id: filters.semester_id,
        class_subject_id: '',
        title: '',
        exam_type: 'quiz',
        exam_date: '',
        start_time: '',
        end_time: '',
        room: '',
        notes: '',
        max_score: '100',
    });

    const classCourses = course_options.filter(
        (c) => c.school_class_id === Number(data.school_class_id),
    );

    const selectClass = (classId: string) => {
        router.get(
            route('exams.index'),
            { school_class_id: classId, semester_id: data.semester_id },
            { replace: true },
        );
    };

    const selectSemester = (semesterId: string) => {
        router.get(
            route('exams.index'),
            { school_class_id: data.school_class_id, semester_id: semesterId },
            { replace: true },
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('exams.store'), {
            preserveScroll: true,                    onSuccess: () => {
                        setData((d) => ({
                            ...d,
                            class_subject_id: '',
                            title: '',
                            exam_date: '',
                            start_time: '',
                            end_time: '',
                            room: '',
                            notes: '',
                            max_score: '100',
                        }));
                    },
        });
    };

    const remove = (exam: ExamRow) => {
        if (confirm(`Remove "${exam.title}" from the calendar?`)) {
            router.delete(route('exams.destroy', exam.id), { preserveScroll: true });
        }
    };

    const removeable = (exam: ExamRow) => exam.can_delete;

    const changeStatus = (exam: ExamRow, status: string) => {
        router.post(
            route('exams.status', exam.id),
            { status },
            { preserveScroll: true },
        );
    };

    // The one action the current user may take on this exam, or null.
    const statusAction = (exam: ExamRow): { label: string; to: string } | null => {
        if (!exam.can_delete) return null;
        if (exam.status === 'scheduled') return { label: 'Start exam', to: 'in_progress' };
        if (exam.status === 'in_progress') return { label: 'Mark complete', to: 'completed' };
        if (exam.status === 'completed') return { label: 'Reopen', to: 'in_progress' };
        return null;
    };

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

    // Group exams by date for a calendar-like listing.
    const byDate = exams.reduce<Record<string, ExamRow[]>>((groups, exam) => {
        const key = exam.exam_date ?? 'unknown';
        (groups[key] ??= []).push(exam);
        return groups;
    }, {});

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Exams Calendar
                </h2>
            }
        >
            <Head title="Exams" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-6 flex flex-wrap items-end gap-4 rounded-lg bg-white p-4 shadow-sm">
                        <div>
                            <label htmlFor="class" className="block text-sm font-medium text-gray-700">
                                Class
                            </label>
                            <select
                                id="class"
                                value={data.school_class_id}
                                onChange={(e) => selectClass(e.target.value)}
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Select a class…</option>
                                {classes.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="semester" className="block text-sm font-medium text-gray-700">
                                Semester
                            </label>
                            <select
                                id="semester"
                                value={data.semester_id}
                                onChange={(e) => selectSemester(e.target.value)}
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {semesters.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                        {s.is_active ? ' (active)' : ''}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <a
                            href={route('exams.export', {
                                school_class_id: data.school_class_id,
                                semester_id: data.semester_id,
                            })}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="ml-auto inline-flex items-center gap-2 rounded-full bg-[var(--app-accent)] px-4 py-2 text-sm font-semibold text-black shadow-sm transition hover:bg-[var(--app-accent-hover)] focus:outline-none focus:ring-2 focus:ring-[var(--app-accent)] focus:ring-offset-2"
                        >
                            <svg
                                className="h-4 w-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                strokeWidth={2}
                                stroke="currentColor"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"
                                />
                            </svg>
                            Download PDF
                        </a>
                    </div>

                    {data.school_class_id ? (
                        <>
                            <form
                                onSubmit={submit}
                                className="mb-6 grid grid-cols-1 gap-4 rounded-lg bg-white p-4 shadow-sm sm:grid-cols-4"
                            >
                                <div className="sm:col-span-2">
                                    <label htmlFor="course" className="block text-sm font-medium text-gray-700">
                                        Course
                                    </label>
                                    <select
                                        id="course"
                                        value={data.class_subject_id}
                                        onChange={(e) => setData('class_subject_id', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Select a subject…</option>
                                        {classCourses.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.subject_name}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.class_subject_id && (
                                        <p className="mt-1 text-xs text-red-600">{errors.class_subject_id}</p>
                                    )}
                                </div>
                                <div className="sm:col-span-2">
                                    <label htmlFor="title" className="block text-sm font-medium text-gray-700">
                                        Title
                                    </label>
                                    <input
                                        id="title"
                                        type="text"
                                        value={data.title}
                                        onChange={(e) => setData('title', e.target.value)}
                                        placeholder="e.g. Midterm — Algebra"
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    {errors.title && (
                                        <p className="mt-1 text-xs text-red-600">{errors.title}</p>
                                    )}
                                </div>
                                <div>
                                    <label htmlFor="exam-type" className="block text-sm font-medium text-gray-700">
                                        Type
                                    </label>
                                    <select
                                        id="exam-type"
                                        value={data.exam_type}
                                        onChange={(e) => setData('exam_type', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        {Object.entries(TYPE_META).map(([value, meta]) => (
                                            <option key={value} value={value}>
                                                {meta.label}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.exam_type && (
                                        <p className="mt-1 text-xs text-red-600">{errors.exam_type}</p>
                                    )}
                                </div>
                                <div>
                                    <label htmlFor="exam-date" className="block text-sm font-medium text-gray-700">
                                        Date
                                    </label>
                                    <input
                                        id="exam-date"
                                        type="date"
                                        value={data.exam_date}
                                        onChange={(e) => setData('exam_date', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    {errors.exam_date && (
                                        <p className="mt-1 text-xs text-red-600">{errors.exam_date}</p>
                                    )}
                                </div>
                                <div>
                                    <label htmlFor="start-time" className="block text-sm font-medium text-gray-700">
                                        Start
                                    </label>
                                    <input
                                        id="start-time"
                                        type="time"
                                        value={data.start_time}
                                        onChange={(e) => setData('start_time', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    {errors.start_time && (
                                        <p className="mt-1 text-xs text-red-600">{errors.start_time}</p>
                                    )}
                                </div>
                                <div>
                                    <label htmlFor="end-time" className="block text-sm font-medium text-gray-700">
                                        End
                                    </label>
                                    <input
                                        id="end-time"
                                        type="time"
                                        value={data.end_time}
                                        onChange={(e) => setData('end_time', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    {errors.end_time && (
                                        <p className="mt-1 text-xs text-red-600">{errors.end_time}</p>
                                    )}
                                </div>
                                <div>
                                    <label htmlFor="room" className="block text-sm font-medium text-gray-700">
                                        Room
                                    </label>
                                    <input
                                        id="room"
                                        type="text"
                                        value={data.room}
                                        onChange={(e) => setData('room', e.target.value)}
                                        placeholder="e.g. Hall A"
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <label htmlFor="notes" className="block text-sm font-medium text-gray-700">
                                        Notes
                                    </label>
                                    <input
                                        id="notes"
                                        type="text"
                                        value={data.notes}
                                        onChange={(e) => setData('notes', e.target.value)}
                                        placeholder="Optional — duration, instructions…"
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="max-score" className="block text-sm font-medium text-gray-700">
                                        Out of
                                    </label>
                                    <input
                                        id="max-score"
                                        type="number"
                                        min="0.01"
                                        step="0.5"
                                        value={data.max_score}
                                        onChange={(e) => setData('max_score', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    {errors.max_score && (
                                        <p className="mt-1 text-xs text-red-600">{errors.max_score}</p>
                                    )}
                                </div>
                                <div className="flex items-end justify-end sm:col-span-4">
                                    <PrimaryButton disabled={processing}>
                                        Schedule exam
                                    </PrimaryButton>
                                </div>
                            </form>

                            {exams.length === 0 ? (
                                <p className="rounded-lg bg-white p-10 text-center text-sm text-gray-500 shadow-sm">
                                    No exams scheduled for this class yet.
                                </p>
                            ) : (
                                <div className="space-y-4">
                                    {Object.entries(byDate)
                                        .sort(([a], [b]) => a.localeCompare(b))
                                        .map(([date, dayExams]) => (
                                            <div key={date} className="overflow-hidden rounded-lg bg-white shadow-sm">
                                                <div className="border-b border-gray-100 bg-gray-50 px-5 py-3">
                                                    <h3 className="text-sm font-semibold text-gray-700">
                                                        {fmtDate(date)}
                                                    </h3>
                                                </div>
                                                <ul className="divide-y divide-gray-100">
                                                    {dayExams.map((exam) => {
                                                        const action = statusAction(exam);

                                                        return (
                                                        <li
                                                            key={exam.id}
                                                            className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                                                        >
                                                            <div className="flex items-center gap-3">
                                                                <div className="flex items-center gap-2">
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
                                                                <div>
                                                                    <p className="text-sm font-medium text-gray-900">
                                                                        {exam.title}
                                                                    </p>
                                                                    <p className="text-xs text-gray-500">
                                                                        {exam.subject_name}
                                                                        {exam.class_name
                                                                            ? ` · ${exam.class_name}`
                                                                            : ''}
                                                                        {exam.teacher_name
                                                                            ? ` · ${exam.teacher_name}`
                                                                            : ''}
                                                                    </p>
                                                                </div>
                                                            </div>
                                                            <div className="flex items-center gap-4">
                                                                <div className="text-right text-xs text-gray-500">
                                                                    {fmtTime(exam.start_time) &&
                                                                        `${fmtTime(exam.start_time)}${
                                                                            fmtTime(exam.end_time)
                                                                                ? ` – ${fmtTime(exam.end_time)}`
                                                                                : ''
                                                                        }`}
                                                                    {exam.room && (
                                                                        <span className="ml-2 inline-flex rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600">
                                                                            {exam.room}
                                                                        </span>
                                                                    )}
                                                                    {typeof exam.results_count === 'number' &&
                                                                        exam.results_count > 0 && (
                                                                            <span className="ml-2 inline-flex rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-medium text-emerald-700">
                                                                                {exam.results_count} result
                                                                                {exam.results_count === 1 ? '' : 's'}
                                                                            </span>
                                                                        )}
                                                                </div>
                                                                <div className="flex items-center gap-3">
                                                                    {removeable(exam) && (
                                                                        <>
                                                                            <a
                                                                                href={route('exams.results', exam.id)}
                                                                                className="text-xs font-semibold text-indigo-600 transition hover:text-indigo-500"
                                                                            >
                                                                                Results
                                                                            </a>
                                                                            {action && (
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() =>
                                                                                        changeStatus(exam, action.to)
                                                                                    }
                                                                                    className="rounded-md border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-50"
                                                                                >
                                                                                    {action.label}
                                                                                </button>
                                                                            )}
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => remove(exam)}
                                                                                className="text-xs font-medium text-red-600 transition hover:text-red-500"
                                                                            >
                                                                                Remove
                                                                            </button>
                                                                        </>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        </li>
                                                        );
                                                    })}
                                                </ul>
                                            </div>
                                        ))}
                                </div>
                            )}
                        </>
                    ) : (
                        <p className="rounded-lg bg-white p-10 text-center text-sm text-gray-500 shadow-sm">
                            Select a class to build its exams calendar.
                        </p>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
