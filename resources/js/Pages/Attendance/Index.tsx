import InputLabel from '@/Components/InputLabel';
import {
    RecordsPageHeader,
    RecordsToolbar,
    SchoolDataTable,
    StatusBadge,
    TableEmptyState,
} from '@/Components/SchoolDataTable';
import Select from '@/Components/Select';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { AttendanceStatus } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';

interface RosterRow {
    student_id: number;
    student_number: string;
    student_name: string;
    status: AttendanceStatus;
    remark: string;
}

interface IndexProps {
    classes: { id: number; name: string }[];
    filters: { school_class_id: string; date: string; period: string };
    // Timetable periods available for the selected class + weekday (1…12).
    periods: number[];
    hijri_date: string | null;
    roster: RosterRow[];
}

const statusOptions: {
    value: AttendanceStatus;
    label: string;
    tone: 'success' | 'warning' | 'info' | 'danger';
}[] = [
    { value: 'present', label: 'Present', tone: 'success' },
    { value: 'late', label: 'Late', tone: 'warning' },
    { value: 'excused', label: 'Excused', tone: 'info' },
    { value: 'absent', label: 'Absent', tone: 'danger' },
];

export default function Index({
    classes,
    filters,
    periods,
    hijri_date,
    roster,
}: IndexProps) {
    const { data, setData, post, processing } = useForm<{
        school_class_id: string;
        date: string;
        period: string;
        attendance: RosterRow[];
    }>({
        school_class_id: filters.school_class_id,
        date: filters.date,
        period: filters.period ?? '0',
        attendance: roster,
    });

    const selectedClass = classes.find(
        (schoolClass) => schoolClass.id === Number(filters.school_class_id),
    );
    const counts = statusOptions.map((option) => ({
        ...option,
        count: data.attendance.filter((row) => row.status === option.value)
            .length,
    }));

    const selectContext = (next: {
        school_class_id: string;
        date: string;
        period?: string;
    }) => {
        router.get(route('attendance.index'), next, {
            preserveState: false,
            preserveScroll: true,
            replace: true,
        });
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post(route('attendance.store'), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <RecordsPageHeader
                    eyebrow="Academics · Daily register"
                    title="Attendance"
                    description="Record the selected class once, spot exceptions quickly, and keep remarks attached to the correct school day."
                    actions={
                        <button
                            type="submit"
                            form="attendance-form"
                            disabled={processing || roster.length === 0}
                            className="records-primary-action disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            {processing ? 'Saving…' : 'Save attendance'}
                        </button>
                    }
                />
            }
        >
            <Head title="Attendance" />

            <form
                id="attendance-form"
                onSubmit={submit}
                className="records-page mx-auto max-w-7xl"
            >
                <RecordsToolbar label="Attendance context">
                    <div className="records-filter-field" data-grow="true">
                        <InputLabel htmlFor="class" value="Class" />
                        <Select
                            id="class"
                            value={filters.school_class_id}
                            onChange={(event) =>
                                selectContext({
                                    school_class_id: event.target.value,
                                    date: filters.date,
                                })
                            }
                            className="mt-1 w-full"
                        >
                            {classes.map((schoolClass) => (
                                <option key={schoolClass.id} value={schoolClass.id}>
                                    {schoolClass.name}
                                </option>
                            ))}
                        </Select>
                    </div>
                    <div className="records-filter-field">
                        <InputLabel htmlFor="date" value="School day" />
                        <input
                            id="date"
                            type="date"
                            value={filters.date}
                            onChange={(event) =>
                                selectContext({
                                    school_class_id: filters.school_class_id,
                                    date: event.target.value,
                                })
                            }
                            className="mt-1 block w-full"
                        />
                        {hijri_date && (
                            <p className="mt-1 text-xs text-white/40">
                                {hijri_date}
                            </p>
                        )}
                    </div>
                    <div className="records-filter-field">
                        <InputLabel htmlFor="period" value="Period" />
                        <Select
                            id="period"
                            value={filters.period ?? '0'}
                            onChange={(event) =>
                                selectContext({
                                    school_class_id: filters.school_class_id,
                                    date: filters.date,
                                    period: event.target.value,
                                })
                            }
                            className="mt-1 w-full"
                        >
                            <option value="0">Whole day</option>
                            {periods.map((period) => (
                                <option key={period} value={period}>
                                    Period {period}
                                </option>
                            ))}
                        </Select>
                    </div>
                    <div className="flex flex-wrap gap-2" aria-label="Attendance totals">
                        {counts.map((item) => (
                            <StatusBadge key={item.value} tone={item.tone}>
                                {item.count} {item.label}
                            </StatusBadge>
                        ))}
                    </div>
                </RecordsToolbar>

                <SchoolDataTable
                    caption="Attendance roster"
                    recordLabel={roster.length === 1 ? 'student in roster' : 'students in roster'}
                    total={roster.length}
                    minWidthClassName="min-w-[54rem]"
                    hint={`${selectedClass?.name ?? 'Selected class'} · ${filters.date}${
                        Number(filters.period) > 0 ? ` · Period ${filters.period}` : ''
                    }${hijri_date ? ` · ${hijri_date}` : ''}`}
                >
                    <thead>
                        <tr>
                            <th scope="col">Student</th>
                            <th scope="col">Attendance status</th>
                            <th scope="col">Remark</th>
                        </tr>
                    </thead>
                    <tbody>
                        {data.attendance.map((row, index) => {
                            const setRow = (patch: Partial<RosterRow>) => {
                                const next = [...data.attendance];
                                next[index] = { ...row, ...patch };
                                setData('attendance', next);
                            };

                            return (
                                <tr key={row.student_id}>
                                    <td className="whitespace-nowrap">
                                        <p className="school-table-primary">
                                            {row.student_name}
                                        </p>
                                        <p className="school-table-secondary font-mono">
                                            {row.student_number}
                                        </p>
                                    </td>
                                    <td>
                                        <div
                                            className="flex flex-wrap gap-1.5"
                                            role="group"
                                            aria-label={`Attendance status for ${row.student_name}`}
                                        >
                                            {statusOptions.map((option) => (
                                                <button
                                                    key={option.value}
                                                    type="button"
                                                    onClick={() =>
                                                        setRow({
                                                            status: option.value,
                                                        })
                                                    }
                                                    aria-pressed={
                                                        row.status === option.value
                                                    }
                                                    className={`attendance-status-choice ${
                                                        row.status === option.value
                                                            ? 'is-selected'
                                                            : ''
                                                    }`}
                                                    data-tone={option.tone}
                                                >
                                                    {option.label}
                                                </button>
                                            ))}
                                        </div>
                                    </td>
                                    <td>
                                        <input
                                            type="text"
                                            value={row.remark}
                                            onChange={(event) =>
                                                setRow({
                                                    remark: event.target.value,
                                                })
                                            }
                                            aria-label={`Remark for ${row.student_name}`}
                                            placeholder="Optional note"
                                            className="w-full min-w-52"
                                        />
                                    </td>
                                </tr>
                            );
                        })}
                        {roster.length === 0 && (
                            <TableEmptyState
                                colSpan={3}
                                title="No students in this roster"
                                description="Enroll students in this class before recording attendance for the selected school day."
                            />
                        )}
                    </tbody>
                </SchoolDataTable>
            </form>
        </AuthenticatedLayout>
    );
}
