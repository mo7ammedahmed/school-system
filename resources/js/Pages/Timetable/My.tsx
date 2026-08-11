import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { TimetableEntry } from '@/types';

interface MyProps {
    entries: TimetableEntry[];
    class_names: string[];
    semester_name?: string | null;
    period_count: number;
}

const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

export default function My({ entries, class_names, semester_name, period_count }: MyProps) {
    const groups = class_names.map((className) => {
        const classEntries = entries.filter((e) => e.class_name === className);

        return { className, entries: classEntries };
    });

    const renderGrid = (gridEntries: TimetableEntry[]) => (
        <div className="overflow-x-auto rounded-lg bg-white shadow-sm">
            <table className="min-w-full divide-y divide-gray-200">
                <thead className="bg-gray-50">
                    <tr>
                        <th className="w-20 px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            Period
                        </th>
                        {DAYS.map((day) => (
                            <th key={day} className="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                {day.slice(0, 3)}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-gray-200">
                    {Array.from({ length: period_count }, (_, i) => i + 1).map((period) => (
                        <tr key={period}>
                            <td className="px-3 py-2 text-sm font-medium text-gray-400">{period}</td>
                            {DAYS.map((day, dayIndex) => {
                                const slot = gridEntries.find(
                                    (e) => e.day_of_week === dayIndex + 1 && e.period === period,
                                );

                                return (
                                    <td key={day} className="px-2 py-2 align-top">
                                        {slot ? (
                                            <div className="rounded-md bg-emerald-50 p-2 ring-1 ring-emerald-100">
                                                <p className="text-xs font-semibold text-emerald-800">
                                                    {slot.subject_name}
                                                </p>
                                                <p className="text-[11px] text-emerald-600">
                                                    {slot.subject_code}
                                                    {slot.room ? ` · ${slot.room}` : ''}
                                                </p>
                                                {slot.teacher_name && (
                                                    <p className="mt-0.5 text-[11px] text-emerald-500">
                                                        {slot.teacher_name}
                                                    </p>
                                                )}
                                            </div>
                                        ) : (
                                            <span className="text-xs text-gray-300">—</span>
                                        )}
                                    </td>
                                );
                            })}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    My Timetable
                </h2>
            }
        >
            <Head title="My Timetable" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {semester_name && (
                        <p className="text-sm text-gray-500">
                            {semester_name}
                            {class_names.length > 1 ? ' — all your classes' : ''}
                        </p>
                    )}

                    {entries.length === 0 ? (
                        <p className="rounded-lg bg-white p-10 text-center text-sm text-gray-500 shadow-sm">
                            No timetable has been published for your class yet.
                        </p>
                    ) : (
                        groups.map((group) => (
                            <div key={group.className} className="space-y-2">
                                <h3 className="text-sm font-semibold text-gray-700">
                                    {group.className}
                                </h3>
                                {renderGrid(group.entries)}
                            </div>
                        ))
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
