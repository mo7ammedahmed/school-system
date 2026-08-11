import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, router, useForm } from '@inertiajs/react';
import { TimetableEntry } from '@/types';

interface CourseOption {
    id: number;
    school_class_id: number;
    subject_id: number;
    class_name: string;
    subject_name: string;
}

interface IndexProps {
    classes: { id: number; name: string }[];
    semesters: { id: number; name: string; is_active: boolean }[];
    filters: { school_class_id: string; semester_id: string };
    course_options: CourseOption[];
    entries: TimetableEntry[];
}

const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

export default function Index({
    classes,
    semesters,
    filters,
    course_options,
    entries,
}: IndexProps) {
    const { data, setData, post, processing, errors } = useForm<{
        school_class_id: string;
        semester_id: string;
        class_subject_id: string;
        day_of_week: string;
        period: string;
        room: string;
    }>({
        school_class_id: filters.school_class_id,
        semester_id: filters.semester_id,
        class_subject_id: '',
        day_of_week: '1',
        period: '1',
        room: '',
    });

    const classCourses = course_options.filter(
        (c) => c.school_class_id === Number(data.school_class_id),
    );

    const selectClass = (classId: string) => {
        router.get(
            route('timetable.index'),
            { school_class_id: classId, semester_id: data.semester_id },
            { preserveState: true, replace: true },
        );
    };

    const selectSemester = (semesterId: string) => {
        router.get(
            route('timetable.index'),
            { school_class_id: data.school_class_id, semester_id: semesterId },
            { preserveState: true, replace: true },
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('timetable.store'), { preserveScroll: true });
    };

    const remove = (entry: TimetableEntry) => {
        router.delete(route('timetable.destroy', entry.id), { preserveScroll: true });
    };

    const periodCount = Math.max(8, ...entries.map((e) => e.period));

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Timetable
                </h2>
            }
        >
            <Head title="Timetable" />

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
                    </div>

                    {data.school_class_id ? (
                        <>
                            <form
                                onSubmit={submit}
                                className="mb-6 flex flex-wrap items-end gap-4 rounded-lg bg-white p-4 shadow-sm"
                            >
                                <div className="min-w-56">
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
                                <div>
                                    <label htmlFor="day" className="block text-sm font-medium text-gray-700">
                                        Day
                                    </label>
                                    <select
                                        id="day"
                                        value={data.day_of_week}
                                        onChange={(e) => setData('day_of_week', e.target.value)}
                                        className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        {DAYS.map((day, i) => (
                                            <option key={day} value={i + 1}>
                                                {day}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label htmlFor="period" className="block text-sm font-medium text-gray-700">
                                        Period
                                    </label>
                                    <select
                                        id="period"
                                        value={data.period}
                                        onChange={(e) => setData('period', e.target.value)}
                                        className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        {Array.from({ length: 12 }, (_, i) => i + 1).map((p) => (
                                            <option key={p} value={p}>
                                                Period {p}
                                            </option>
                                        ))}
                                    </select>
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
                                        placeholder="e.g. Lab 2"
                                        className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <PrimaryButton disabled={processing}>
                                    Add lesson
                                </PrimaryButton>
                            </form>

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
                                        {Array.from({ length: periodCount }, (_, i) => i + 1).map((period) => (
                                            <tr key={period}>
                                                <td className="px-3 py-2 text-sm font-medium text-gray-400">
                                                    {period}
                                                </td>
                                                {DAYS.map((day, dayIndex) => {
                                                    const slot = entries.find(
                                                        (e) => e.day_of_week === dayIndex + 1 && e.period === period,
                                                    );

                                                    return (
                                                        <td key={day} className="px-2 py-2 align-top">
                                                            {slot ? (
                                                                <div className="rounded-md bg-indigo-50 p-2 ring-1 ring-indigo-100">
                                                                    <p className="text-xs font-semibold text-indigo-800">
                                                                        {slot.subject_name}
                                                                    </p>
                                                                    <p className="text-[11px] text-indigo-500">
                                                                        {slot.subject_code}
                                                                        {slot.room ? ` · ${slot.room}` : ''}
                                                                    </p>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => remove(slot)}
                                                                        className="mt-1 rounded px-1 text-[11px] font-medium text-red-500 transition hover:bg-red-50"
                                                                    >
                                                                        Remove
                                                                    </button>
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
                        </>
                    ) : (
                        <p className="rounded-lg bg-white p-10 text-center text-sm text-gray-500 shadow-sm">
                            Select a class to build its weekly timetable.
                        </p>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
