import {
    RecordsPageHeader,
    RecordsToolbar,
    SchoolDataTable,
    StatusBadge,
    TableEmptyState,
} from '@/Components/SchoolDataTable';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { GradeType } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

interface GradeRow {
    id: number;
    grade_type: GradeType;
    title?: string | null;
    score: number;
    max_score: number;
    percentage: number;
    graded_at?: string | null;
}

interface RosterStudent {
    student_id: number;
    student_number: string;
    student_name: string;
    grades: GradeRow[];
}

interface ClassSubjectPair {
    school_class_id: number;
    subject_id: number;
    class_name: string;
    subject_name: string;
}

interface IndexProps {
    pairs: ClassSubjectPair[];
    filters: {
        school_class_id: string;
        subject_id: string;
        semester_id: string;
    };
    semesters: { id: number; name: string }[];
    course: {
        id: number;
        class_name: string;
        subject_name: string;
    } | null;
    roster: RosterStudent[];
}

const typeTone: Record<
    GradeType,
    'neutral' | 'info' | 'warning' | 'danger' | 'success'
> = {
    homework: 'neutral',
    quiz: 'info',
    midterm: 'warning',
    final: 'danger',
    assessment: 'success',
};

const gradeTypes: GradeType[] = [
    'homework',
    'quiz',
    'midterm',
    'final',
    'assessment',
];

function averageGrade(grades: GradeRow[]): number | null {
    if (grades.length === 0) return null;

    return (
        Math.round(
            (grades.reduce((sum, grade) => sum + grade.percentage, 0) /
                grades.length) *
                10,
        ) / 10
    );
}

export default function Index({
    pairs,
    filters,
    semesters,
    course,
    roster,
}: IndexProps) {
    const [addingFor, setAddingFor] = useState<number | null>(null);
    const { data, setData, post, processing, errors, reset } = useForm({
        class_subject_id: course?.id ?? 0,
        semester_id: Number(filters.semester_id) || 0,
        student_id: 0,
        grade_type: 'assessment' as GradeType,
        title: '',
        score: '',
        max_score: '100',
        graded_at: new Date().toISOString().slice(0, 10),
        remark: '',
    });

    const classes = pairs.filter(
        (pair, index, all) =>
            all.findIndex(
                (candidate) =>
                    candidate.school_class_id === pair.school_class_id,
            ) === index,
    );
    const subjects = pairs.filter(
        (pair) =>
            pair.school_class_id === Number(filters.school_class_id),
    );
    const semesterName = semesters.find(
        (semester) => semester.id === Number(filters.semester_id),
    )?.name;

    const applyFilter = (
        key: 'school_class_id' | 'subject_id' | 'semester_id',
        value: string,
    ) => {
        const next = { ...filters, [key]: value };

        if (key === 'school_class_id') {
            next.subject_id = String(
                pairs.find(
                    (pair) => pair.school_class_id === Number(value),
                )?.subject_id ?? '',
            );
        }

        router.get(route('grades.index'), next, {
            preserveState: false,
            preserveScroll: true,
            replace: true,
        });
    };

    const openAdd = (studentId: number) => {
        setData((current) => ({
            ...current,
            class_subject_id: course?.id ?? 0,
            semester_id: Number(filters.semester_id) || 0,
            student_id: studentId,
            title: '',
            score: '',
        }));
        setAddingFor(studentId);
    };

    const closeAdd = () => {
        setAddingFor(null);
        reset('title', 'score');
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        post(route('grades.store'), {
            preserveScroll: true,
            onSuccess: closeAdd,
        });
    };

    const destroyGrade = (grade: GradeRow, student: RosterStudent) => {
        if (
            confirm(
                `Delete the ${grade.grade_type} grade for ${student.student_name}?`,
            )
        ) {
            router.delete(route('grades.destroy', grade.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <RecordsPageHeader
                    eyebrow="Academics · Assessment ledger"
                    title="Grades"
                    description="Review each class roster, record assessment evidence, and see student averages without leaving the ledger."
                />
            }
        >
            <Head title="Grades" />

            <div className="records-page mx-auto max-w-7xl">
                <RecordsToolbar label="Gradebook context">
                    <div className="records-filter-field">
                        <label htmlFor="class" className="form-label">
                            Class
                        </label>
                        <select
                            id="class"
                            value={filters.school_class_id}
                            onChange={(event) =>
                                applyFilter(
                                    'school_class_id',
                                    event.target.value,
                                )
                            }
                            className="mt-1 block w-full"
                        >
                            {classes.length === 0 && (
                                <option value="">No classes configured</option>
                            )}
                            {classes.map((pair) => (
                                <option
                                    key={pair.school_class_id}
                                    value={pair.school_class_id}
                                >
                                    {pair.class_name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="records-filter-field">
                        <label htmlFor="subject" className="form-label">
                            Subject
                        </label>
                        <select
                            id="subject"
                            value={filters.subject_id}
                            onChange={(event) =>
                                applyFilter('subject_id', event.target.value)
                            }
                            className="mt-1 block w-full"
                        >
                            {subjects.length === 0 && (
                                <option value="">No subjects assigned</option>
                            )}
                            {subjects.map((pair) => (
                                <option
                                    key={pair.subject_id}
                                    value={pair.subject_id}
                                >
                                    {pair.subject_name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="records-filter-field">
                        <label htmlFor="semester" className="form-label">
                            Semester
                        </label>
                        <select
                            id="semester"
                            value={filters.semester_id}
                            onChange={(event) =>
                                applyFilter('semester_id', event.target.value)
                            }
                            className="mt-1 block w-full"
                        >
                            {semesters.map((semester) => (
                                <option key={semester.id} value={semester.id}>
                                    {semester.name}
                                </option>
                            ))}
                        </select>
                    </div>
                </RecordsToolbar>

                {course && (
                    <div className="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-[var(--app-radius-card)] border border-white/8 bg-white/[0.025] px-5 py-4">
                        <div>
                            <p className="records-eyebrow">Selected course</p>
                            <h2 className="text-xl text-white">
                                {course.subject_name}
                            </h2>
                            <p className="mt-1 text-xs text-white/40">
                                {course.class_name} · {semesterName ?? 'Semester'}
                            </p>
                        </div>
                        <StatusBadge tone="info">
                            {roster.length} enrolled
                        </StatusBadge>
                    </div>
                )}

                <SchoolDataTable
                    caption="Grade ledger"
                    recordLabel={
                        roster.length === 1
                            ? 'student in gradebook'
                            : 'students in gradebook'
                    }
                    total={roster.length}
                    minWidthClassName="min-w-[60rem]"
                    hint="Each entry shows the recorded score and assessment type."
                >
                    <thead>
                        <tr>
                            <th scope="col">Student</th>
                            <th scope="col">Entries</th>
                            <th scope="col">Average</th>
                            <th scope="col" className="text-end">
                                Record grade
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {roster.map((student) => {
                            const average = averageGrade(student.grades);

                            return (
                                <tr key={student.student_id}>
                                    <td className="whitespace-nowrap align-top">
                                        <p className="school-table-primary">
                                            {student.student_name}
                                        </p>
                                        <p className="school-table-secondary font-mono">
                                            {student.student_number}
                                        </p>
                                    </td>
                                    <td className="align-top">
                                        {student.grades.length === 0 ? (
                                            <span className="text-sm text-white/35">
                                                No entries yet
                                            </span>
                                        ) : (
                                            <div className="flex flex-wrap gap-1.5">
                                                {student.grades.map((grade) => (
                                                    <span
                                                        key={grade.id}
                                                        className="inline-flex items-center gap-1.5 rounded-xl border border-white/8 bg-white/[0.025] px-2 py-1 text-xs"
                                                    >
                                                        <StatusBadge
                                                            tone={
                                                                typeTone[
                                                                    grade
                                                                        .grade_type
                                                                ]
                                                            }
                                                        >
                                                            {grade.grade_type}
                                                        </StatusBadge>
                                                        <span className="tabular-nums text-white/75">
                                                            {grade.score}/
                                                            {grade.max_score}
                                                        </span>
                                                        {grade.title && (
                                                            <span className="max-w-36 truncate text-white/40">
                                                                {grade.title}
                                                            </span>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                destroyGrade(
                                                                    grade,
                                                                    student,
                                                                )
                                                            }
                                                            aria-label={`Delete ${grade.grade_type} grade for ${student.student_name}`}
                                                            className="school-table-action !min-h-0 !px-1 !py-0"
                                                            data-tone="danger"
                                                        >
                                                            ×
                                                        </button>
                                                    </span>
                                                ))}
                                            </div>
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap align-top font-semibold tabular-nums text-white">
                                        {average === null ? '—' : `${average}%`}
                                    </td>
                                    <td className="whitespace-nowrap text-end align-top">
                                        {addingFor === student.student_id ? (
                                            <form
                                                onSubmit={submit}
                                                className="ms-auto grid w-56 gap-2 rounded-xl border border-white/10 bg-black/30 p-3 text-start"
                                            >
                                                <label className="sr-only" htmlFor={`grade-type-${student.student_id}`}>
                                                    Assessment type for {student.student_name}
                                                </label>
                                                <select
                                                    id={`grade-type-${student.student_id}`}
                                                    value={data.grade_type}
                                                    onChange={(event) =>
                                                        setData(
                                                            'grade_type',
                                                            event.target
                                                                .value as GradeType,
                                                        )
                                                    }
                                                    className="w-full text-xs"
                                                >
                                                    {gradeTypes.map((type) => (
                                                        <option
                                                            key={type}
                                                            value={type}
                                                        >
                                                            {type}
                                                        </option>
                                                    ))}
                                                </select>
                                                <input
                                                    type="text"
                                                    value={data.title}
                                                    onChange={(event) =>
                                                        setData(
                                                            'title',
                                                            event.target.value,
                                                        )
                                                    }
                                                    aria-label={`Assessment title for ${student.student_name}`}
                                                    placeholder="Title (optional)"
                                                    className="w-full text-xs"
                                                />
                                                <div className="grid grid-cols-[1fr_auto_1fr] items-center gap-1 text-xs text-white/40">
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        value={data.score}
                                                        onChange={(event) =>
                                                            setData(
                                                                'score',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        aria-label={`Score for ${student.student_name}`}
                                                        placeholder="Score"
                                                        className="w-full text-xs"
                                                    />
                                                    <span aria-hidden="true">/</span>
                                                    <input
                                                        type="number"
                                                        min="0.01"
                                                        step="0.01"
                                                        value={data.max_score}
                                                        onChange={(event) =>
                                                            setData(
                                                                'max_score',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        aria-label={`Maximum score for ${student.student_name}`}
                                                        className="w-full text-xs"
                                                    />
                                                </div>
                                                {(errors.score ||
                                                    errors.max_score) && (
                                                    <p className="field-error">
                                                        {errors.score ??
                                                            errors.max_score}
                                                    </p>
                                                )}
                                                <div className="flex justify-end gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={closeAdd}
                                                        className="school-table-action"
                                                    >
                                                        Cancel
                                                    </button>
                                                    <button
                                                        type="submit"
                                                        disabled={processing}
                                                        className="school-table-action text-[var(--app-success)]"
                                                    >
                                                        {processing
                                                            ? 'Saving…'
                                                            : 'Save'}
                                                    </button>
                                                </div>
                                            </form>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openAdd(student.student_id)
                                                }
                                                className="records-secondary-action !min-h-0 !px-3 !py-2"
                                                aria-label={`Add grade for ${student.student_name}`}
                                            >
                                                + Add grade
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                        {roster.length === 0 && (
                            <TableEmptyState
                                colSpan={4}
                                title={
                                    course
                                        ? 'No students in this gradebook'
                                        : 'No gradebook is available'
                                }
                                description={
                                    course
                                        ? 'Enroll students in the selected class before recording assessment results.'
                                        : 'Assign a subject to a class and teacher to begin recording grades.'
                                }
                            />
                        )}
                    </tbody>
                </SchoolDataTable>
            </div>
        </AuthenticatedLayout>
    );
}
