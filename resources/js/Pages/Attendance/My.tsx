import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { AttendanceStatus } from '@/types';

interface AttendanceCard {
    student: {
        id: number;
        full_name: string;
        student_number: string;
    };
    summary: {
        present: number;
        late: number;
        excused: number;
        absent: number;
        total_days: number;
        attendance_rate: number;
    };
    recent: {
        id: number;
        attendance_date: string;
        hijri_date?: string | null;
        period: number;
        status: AttendanceStatus;
        remark?: string | null;
        class_name: string;
    }[];
}

interface MyProps {
    cards: AttendanceCard[];
    semester_name?: string | null;
}

const statusBadge: Record<AttendanceStatus, string> = {
    present: 'bg-green-100 text-green-700',
    late: 'bg-yellow-100 text-yellow-700',
    excused: 'bg-blue-100 text-blue-700',
    absent: 'bg-red-100 text-red-700',
};

const statusLabel: Record<AttendanceStatus, string> = {
    present: 'Present',
    late: 'Late',
    excused: 'Excused',
    absent: 'Absent',
};

export default function My({ cards, semester_name }: MyProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    My Attendance
                </h2>
            }
        >
            <Head title="My Attendance" />

            <div className="py-12">
                <div className="mx-auto max-w-5xl space-y-8 sm:px-6 lg:px-8">
                    {cards.length === 0 && (
                        <p className="rounded-lg bg-white p-8 text-center text-sm text-gray-500 shadow-sm">
                            No attendance records are available for your
                            account yet.
                        </p>
                    )}

                    {cards.map((card) => (
                        <div
                            key={card.student.id}
                            className="overflow-hidden bg-white shadow-sm sm:rounded-lg"
                        >
                            <div className="border-b border-gray-200 px-6 py-4">
                                <h3 className="text-base font-semibold text-gray-900">
                                    {card.student.full_name}
                                </h3>
                                <p className="text-xs text-gray-400">
                                    {card.student.student_number}
                                    {semester_name
                                        ? ` · ${semester_name}`
                                        : ''}
                                </p>
                            </div>

                            <div className="grid grid-cols-2 gap-4 px-6 py-4 lg:grid-cols-5">
                                {[
                                    {
                                        label: 'Present',
                                        value: card.summary.present,
                                        tone: 'text-green-600',
                                    },
                                    {
                                        label: 'Late',
                                        value: card.summary.late,
                                        tone: 'text-yellow-600',
                                    },
                                    {
                                        label: 'Excused',
                                        value: card.summary.excused,
                                        tone: 'text-blue-600',
                                    },
                                    {
                                        label: 'Absent',
                                        value: card.summary.absent,
                                        tone: 'text-red-600',
                                    },
                                    {
                                        label: 'Attendance rate',
                                        value: `${card.summary.attendance_rate}%`,
                                        tone: 'text-gray-900',
                                    },
                                ].map((item) => (
                                    <div
                                        key={item.label}
                                        className="rounded-lg bg-gray-50 p-4"
                                    >
                                        <p className="text-xs font-medium uppercase tracking-wider text-gray-500">
                                            {item.label}
                                        </p>
                                        <p
                                            className={`mt-1 text-2xl font-semibold ${item.tone}`}
                                        >
                                            {item.value}
                                        </p>
                                    </div>
                                ))}
                            </div>

                            <div className="border-t border-gray-200">
                                <table className="min-w-full divide-y divide-gray-200">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Date
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Class
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Status
                                            </th>
                                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Remark
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-200 bg-white">
                                        {card.recent.map((record) => (
                                            <tr key={record.id}>
                                                <td className="whitespace-nowrap px-6 py-3 text-sm text-gray-700">
                                                    {record.attendance_date}
                                                    {record.period > 0 && (
                                                        <span className="ml-2 rounded bg-gray-100 px-1.5 py-0.5 text-xs font-medium text-gray-500">
                                                            Period {record.period}
                                                        </span>
                                                    )}
                                                    {record.hijri_date && (
                                                        <span className="mt-0.5 block text-xs text-gray-400">
                                                            {record.hijri_date}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="whitespace-nowrap px-6 py-3 text-sm text-gray-500">
                                                    {record.class_name}
                                                </td>
                                                <td className="whitespace-nowrap px-6 py-3">
                                                    <span
                                                        className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${
                                                            statusBadge[
                                                                record.status
                                                            ]
                                                        }`}
                                                    >
                                                        {statusLabel[record.status]}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-3 text-sm text-gray-500">
                                                    {record.remark || '—'}
                                                </td>
                                            </tr>
                                        ))}
                                        {card.recent.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={4}
                                                    className="px-6 py-8 text-center text-sm text-gray-500"
                                                >
                                                    No attendance marked yet.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
