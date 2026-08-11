import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Exam } from '@/types';

interface ReminderStudent {
    student_id: number;
    student_number: string;
    student_name: string;
    reminders_enabled: boolean;
}

interface MyProps {
    exams: Exam[];
    class_names: string[];
    semester_name?: string | null;
    teacher_view: boolean;
    reminder_students: ReminderStudent[];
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

const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

export default function My({
    exams,
    class_names,
    semester_name,
    teacher_view,
    reminder_students,
}: MyProps) {
    const today = new Date();
    const nowYear = today.getFullYear();
    const nowMonth = today.getMonth(); // 0-based

    // Simple month navigation held in local state.
    const [month, setMonth] = useState({ year: nowYear, month: nowMonth });

    const title = new Date(month.year, month.month, 1).toLocaleDateString('en-GB', {
        month: 'long',
        year: 'numeric',
    });

    const firstDay = new Date(month.year, month.month, 1);
    const daysInMonth = new Date(month.year, month.month + 1, 0).getDate();
    const leadingBlanks = firstDay.getDay();

    const examsByDay = exams.reduce<Record<number, Exam[]>>((groups, exam) => {
        if (!exam.exam_date) return groups;
        const [y, m, d] = exam.exam_date.slice(0, 10).split('-').map(Number);
        if (y === month.year && m - 1 === month.month) {
            (groups[d] ??= []).push(exam);
        }
        return groups;
    }, {});

    const upcoming = exams
        .filter((exam) => exam.exam_date && exam.exam_date >= today.toISOString().slice(0, 10))
        .sort((a, b) => (a.exam_date ?? '').localeCompare(b.exam_date ?? ''))
        .slice(0, 6);

    const moveMonth = (delta: number) => {
        const next = new Date(month.year, month.month + delta, 1);
        setMonth({ year: next.getFullYear(), month: next.getMonth() });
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

    const cells: (number | null)[] = [
        ...Array.from({ length: leadingBlanks }, () => null),
        ...Array.from({ length: daysInMonth }, (_, i) => i + 1),
    ];

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    My Exams
                </h2>
            }
        >
            <Head title="My Exams" />

            <div className="py-12">
                <div className="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">
                    {semester_name && (
                        <p className="text-sm text-gray-500">
                            {semester_name}
                            {class_names.length > 1 ? ' — all your classes' : ''}
                            {teacher_view && (
                                <Link href={route('exams.index')} className="ml-2 text-indigo-600 hover:text-indigo-500">
                                    Manage calendar →
                                </Link>
                            )}
                        </p>
                    )}

                    {/* Month calendar grid */}
                    <div className="overflow-hidden rounded-lg bg-white shadow-sm">
                        <div className="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                            <h3 className="text-base font-semibold text-gray-900">{title}</h3>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() => moveMonth(-1)}
                                    className="rounded-md border border-gray-200 px-3 py-1 text-sm text-gray-600 transition hover:bg-gray-50"
                                >
                                    ←
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setMonth({ year: nowYear, month: nowMonth })}
                                    className="rounded-md border border-gray-200 px-3 py-1 text-sm text-gray-600 transition hover:bg-gray-50"
                                >
                                    Today
                                </button>
                                <button
                                    type="button"
                                    onClick={() => moveMonth(1)}
                                    className="rounded-md border border-gray-200 px-3 py-1 text-sm text-gray-600 transition hover:bg-gray-50"
                                >
                                    →
                                </button>
                            </div>
                        </div>

                        <div className="grid grid-cols-7 border-b border-gray-100 bg-gray-50">
                            {DAYS.map((day) => (
                                <div
                                    key={day}
                                    className="px-2 py-2 text-center text-xs font-medium uppercase tracking-wider text-gray-500"
                                >
                                    {day}
                                </div>
                            ))}
                        </div>

                        <div className="grid grid-cols-7">
                            {cells.map((day, index) => {
                                if (day === null) {
                                    return <div key={`blank-${index}`} className="min-h-24 border-b border-r border-gray-100 bg-gray-50/50" />;
                                }

                                const dayExams = examsByDay[day] ?? [];
                                const isToday =
                                    day === today.getDate() &&
                                    month.month === nowMonth &&
                                    month.year === nowYear;

                                return (
                                    <div
                                        key={day}
                                        className={`min-h-24 border-b border-r border-gray-100 p-1.5 ${
                                            isToday ? 'bg-indigo-50/60' : ''
                                        }`}
                                    >
                                        <span
                                            className={`inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-medium ${
                                                isToday
                                                    ? 'bg-indigo-600 text-white'
                                                    : 'text-gray-700'
                                            }`}
                                        >
                                            {day}
                                        </span>
                                        <div className="mt-1 space-y-1">
                                            {dayExams.slice(0, 2).map((exam) => (
                                                <div
                                                    key={exam.id}
                                                    className={`rounded px-1.5 py-0.5 text-[10px] font-semibold leading-tight ${
                                                        exam.status === 'completed'
                                                            ? 'bg-emerald-100 text-emerald-800'
                                                            : TYPE_META[exam.exam_type]?.chip ??
                                                              'bg-gray-100 text-gray-600'
                                                    }`}
                                                    title={`${exam.title}${fmtTime(exam.start_time) ? ` — ${fmtTime(exam.start_time)}` : ''} · ${
                                                        STATUS_META[exam.status ?? 'scheduled']
                                                            ?.label ?? exam.status
                                                    }`}
                                                >
                                                    {exam.status === 'completed' ? '✓ ' : ''}
                                                    {exam.subject_name}
                                                </div>
                                            ))}
                                            {dayExams.length > 2 && (
                                                <p className="px-1 text-[10px] text-gray-400">
                                                    +{dayExams.length - 2} more
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* Upcoming list */}
                    <div className="overflow-hidden rounded-lg bg-white shadow-sm">
                        <div className="border-b border-gray-100 px-5 py-4">
                            <h3 className="text-base font-semibold text-gray-900">Upcoming Exams</h3>
                        </div>
                        {upcoming.length === 0 ? (
                            <p className="px-5 py-8 text-center text-sm text-gray-500">
                                No upcoming exams scheduled.
                            </p>
                        ) : (
                            <ul className="divide-y divide-gray-100">
                                {upcoming.map((exam) => (
                                    <li
                                        key={exam.id}
                                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                                    >
                                        <div className="flex items-center gap-3">
                                            <span
                                                className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                                                    TYPE_META[exam.exam_type]?.chip ??
                                                    'bg-gray-100 text-gray-600'
                                                }`}
                                            >
                                                {TYPE_META[exam.exam_type]?.label ?? exam.exam_type}
                                            </span>
                                            <div className="flex items-center gap-2">
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                                                        STATUS_META[exam.status ?? 'scheduled']
                                                            ?.chip ?? 'bg-gray-100 text-gray-600'
                                                    }`}
                                                >
                                                    {STATUS_META[exam.status ?? 'scheduled']
                                                        ?.label ?? exam.status}
                                                </span>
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
                                                        {exam.notes ? ` · ${exam.notes}` : ''}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        <div className="text-right text-xs text-gray-500">
                                            <p className="font-medium text-gray-700">{fmtDate(exam.exam_date)}</p>
                                            {fmtTime(exam.start_time) && (
                                                <p>
                                                    {fmtTime(exam.start_time)}
                                                    {fmtTime(exam.end_time)
                                                        ? ` – ${fmtTime(exam.end_time)}`
                                                        : ''}
                                                    {exam.room ? ` · ${exam.room}` : ''}
                                                </p>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    {/* Reminder opt-out card — one row per student (their own, or each child). */}
                    {reminder_students.length > 0 && (
                        <div className="overflow-hidden rounded-lg bg-white shadow-sm">
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
                                <div>
                                    <h3 className="text-base font-semibold text-gray-900">
                                        Exam Reminders
                                    </h3>
                                    <p className="mt-0.5 text-xs text-gray-500">
                                        We email students and parents 48 hours before each exam on the
                                        calendar. Turn it off per student below.
                                    </p>
                                </div>
                            </div>
                            <ul className="divide-y divide-gray-100">
                                {reminder_students.map((student) => (
                                    <li
                                        key={student.student_id}
                                        className="flex items-center justify-between gap-3 px-5 py-3"
                                    >
                                        <div>
                                            <p className="text-sm font-medium text-gray-900">
                                                {student.student_name}
                                            </p>
                                            <p className="text-xs text-gray-400">{student.student_number}</p>
                                        </div>
                                        <button
                                            type="button"
                                            role="switch"
                                            aria-checked={student.reminders_enabled}
                                            aria-label={`Email reminders for ${student.student_name}`}
                                            onClick={() =>
                                                router.post(
                                                    route('exams.reminders.toggle', student.student_id),
                                                    { enabled: !student.reminders_enabled },
                                                    { preserveScroll: true },
                                                )
                                            }
                                            className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 ${
                                                student.reminders_enabled
                                                    ? 'bg-indigo-600'
                                                    : 'bg-gray-300'
                                            }`}
                                        >
                                            <span
                                                className={`inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform ${
                                                    student.reminders_enabled
                                                        ? 'translate-x-5'
                                                        : 'translate-x-0.5'
                                                }`}
                                            />
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
