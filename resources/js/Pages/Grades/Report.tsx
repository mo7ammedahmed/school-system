import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { GradeType, ReportCard } from '@/types';

interface ReportProps {
    card: ReportCard & { student: ReportCard['student'] | null };
    semester_name?: string | null;
    can_view_others: boolean;
}

const typeBadge: Record<GradeType, string> = {
    homework: 'bg-gray-100 text-gray-700',
    quiz: 'bg-blue-100 text-blue-700',
    midterm: 'bg-purple-100 text-purple-700',
    final: 'bg-red-100 text-red-700',
    assessment: 'bg-teal-100 text-teal-700',
};

export default function Report({ card, semester_name, can_view_others }: ReportProps) {
    if (!card.student) {
        return (
            <AuthenticatedLayout
                header={
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Report Card
                    </h2>
                }
            >
                <Head title="Report Card" />
                <div className="py-12">
                    <div className="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                        <p className="rounded-lg bg-white p-10 text-center text-sm text-gray-500 shadow-sm">
                            No linked student found for your account. Contact
                            the school to link a student profile.
                        </p>
                    </div>
                </div>
            </AuthenticatedLayout>
        );
    }

    const letterTone =
        card.overall_average >= 90
            ? 'text-green-600'
            : card.overall_average >= 70
              ? 'text-blue-600'
              : card.overall_average >= 50
                ? 'text-yellow-600'
                : 'text-red-600';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Report Card
                </h2>
            }
        >
            <Head title="Report Card" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl space-y-6 sm:px-6 lg:px-8">
                    {can_view_others && (
                        <p className="rounded-lg bg-indigo-50 px-4 py-3 text-sm text-indigo-700">
                            Report card for{' '}
                            <span className="font-semibold">
                                {card.student.full_name}
                            </span>{' '}
                            ({card.student.student_number})
                        </p>
                    )}

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 px-6 py-5">
                            <div>
                                <h3 className="text-lg font-semibold text-gray-900">
                                    {card.student.full_name}
                                </h3>
                                <p className="text-sm text-gray-500">
                                    {card.student.student_number} ·{' '}
                                    {card.school_class_name}
                                    {semester_name
                                        ? ` · ${semester_name}`
                                        : ''}
                                </p>
                            </div>
                            <div className="text-right">
                                <p className="text-xs font-medium uppercase tracking-wider text-gray-400">
                                    Overall average
                                </p>
                                <p className={`text-3xl font-bold ${letterTone}`}>
                                    {card.overall_average}%
                                </p>
                                <p className={`text-xl font-semibold ${letterTone}`}>
                                    {card.letter_grade}
                                </p>
                            </div>
                            <a
                                href={
                                    can_view_others
                                        ? route('grades.report-pdf-student', {
                                              student: card.student.id,
                                          })
                                        : route('grades.report-pdf')
                                }
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-2 rounded-full border border-[var(--app-accent)]/50 bg-[var(--app-accent)] px-4 py-2 text-sm font-semibold text-black shadow-sm transition hover:bg-[var(--app-accent-hover)] focus:outline-none focus:ring-2 focus:ring-[var(--app-accent)] focus:ring-offset-2"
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
                                        d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"
                                    />
                                </svg>
                                Open PDF
                            </a>
                        </div>

                        <div className="divide-y divide-gray-200">
                            {card.subjects.map((subject) => (
                                <div key={subject.class_subject_id} className="px-6 py-4">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-sm font-semibold text-gray-900">
                                                {subject.subject_name}
                                                {subject.subject_code && (
                                                    <span className="ml-2 text-xs font-normal text-gray-400">
                                                        {subject.subject_code}
                                                    </span>
                                                )}
                                            </p>
                                            {subject.teacher_name && (
                                                <p className="text-xs text-gray-400">
                                                    {subject.teacher_name}
                                                </p>
                                            )}
                                        </div>
                                        <span className="text-sm font-semibold text-gray-900">
                                            {subject.average_percent}%
                                        </span>
                                    </div>
                                    <div className="mt-2 flex flex-wrap gap-1.5">
                                        {subject.grades.map((g) => (
                                            <span
                                                key={g.id}
                                                className="inline-flex items-center gap-1.5 rounded-full bg-gray-50 px-2.5 py-1 text-xs ring-1 ring-gray-200"
                                            >
                                                <span
                                                    className={`rounded px-1 font-medium ${typeBadge[g.grade_type]}`}
                                                >
                                                    {g.grade_type}
                                                </span>
                                                <span className="text-gray-700">
                                                    {g.score}/{g.max_score} (
                                                    {g.percentage}%)
                                                </span>
                                                {g.title && (
                                                    <span className="text-gray-400">
                                                        · {g.title}
                                                    </span>
                                                )}
                                            </span>
                                        ))}
                                        {subject.grades.length === 0 && (
                                            <span className="text-xs text-gray-400">
                                                No grades yet
                                            </span>
                                        )}
                                    </div>
                                </div>
                            ))}
                            {card.subjects.length === 0 && (
                                <p className="px-6 py-10 text-center text-sm text-gray-500">
                                    No grades have been entered yet.
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-200 px-6 py-4">
                            <h3 className="text-base font-semibold text-gray-900">
                                Attendance Summary
                            </h3>
                        </div>
                        <div className="grid grid-cols-2 gap-4 px-6 py-4 lg:grid-cols-5">
                            {[
                                { label: 'Present', value: card.attendance.present, tone: 'text-green-600' },
                                { label: 'Late', value: card.attendance.late, tone: 'text-yellow-600' },
                                { label: 'Excused', value: card.attendance.excused, tone: 'text-blue-600' },
                                { label: 'Absent', value: card.attendance.absent, tone: 'text-red-600' },
                                { label: 'Rate', value: `${card.attendance.attendance_rate}%`, tone: 'text-gray-900' },
                            ].map((item) => (
                                <div key={item.label} className="rounded-lg bg-gray-50 p-4">
                                    <p className="text-xs font-medium uppercase tracking-wider text-gray-500">
                                        {item.label}
                                    </p>
                                    <p className={`mt-1 text-2xl font-semibold ${item.tone}`}>
                                        {item.value}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
