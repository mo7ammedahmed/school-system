import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

interface Course {
    class_subject_id: number;
    school_class_id: number;
    subject_id: number;
    class_name: string;
    subject_name: string;
    subject_code: string | null;
    students: number;
    materials: number;
    quizzes: number;
}

interface IndexProps {
    courses: Course[];
    teacher_name?: string | null;
    semester_name?: string | null;
    can: {
        attendance: boolean;
        grades: boolean;
        materials: boolean;
        quizzes: boolean;
        manage_assignments: boolean;
    };
}

export default function Index({ courses, teacher_name, semester_name, can }: IndexProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    My Teaching
                </h2>
            }
        >
            <Head title="My Teaching" />

            <div className="py-12">
                <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h3 className="text-lg font-semibold text-gray-900">
                                {teacher_name ? `Hi, ${teacher_name}` : 'Teaching assignments'}
                            </h3>
                            <p className="mt-0.5 text-sm text-gray-500">
                                {courses.length} course{courses.length === 1 ? '' : 's'} you
                                teach{can.attendance ? ' — jump into any of them below' : ''}
                                {semester_name ? ` · ${semester_name}` : ''}
                            </p>
                        </div>
                    </div>

                    {courses.length === 0 ? (
                        <div className="rounded-lg bg-white p-10 text-center shadow-sm">
                            <p className="text-sm text-gray-500">
                                No teaching assignments yet. An administrator assigns
                                subjects to classes and teachers from
                                {can.manage_assignments ? (
                                    <>
                                        {' '}
                                        <Link
                                            href={route('class-subjects.index')}
                                            className="font-medium text-indigo-600 hover:text-indigo-500"
                                        >
                                            Class Subjects
                                        </Link>
                                        .
                                    </>
                                ) : (
                                    ' Class Subjects.'
                                )}
                            </p>
                        </div>
                    ) : (
                        <div className="grid gap-5 md:grid-cols-2">
                            {courses.map((course) => (
                                <div
                                    key={course.class_subject_id}
                                    className="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200/70"
                                >
                                    <div className="flex items-start justify-between gap-3 px-6 pt-5">
                                        <div>
                                            <p className="text-[11px] font-medium uppercase tracking-wider text-gray-400">
                                                {course.class_name}
                                            </p>
                                            <h4 className="mt-1 text-lg font-semibold text-gray-900">
                                                {course.subject_name}
                                                {course.subject_code && (
                                                    <span className="ms-2 text-xs font-medium text-gray-400">
                                                        {course.subject_code}
                                                    </span>
                                                )}
                                            </h4>
                                        </div>
                                        <div className="flex shrink-0 gap-5 text-center">
                                            <div>
                                                <p className="text-xl font-semibold text-indigo-600">
                                                    {course.students}
                                                </p>
                                                <p className="text-[11px] text-gray-400">Students</p>
                                            </div>
                                            <div>
                                                <p className="text-xl font-semibold text-emerald-600">
                                                    {course.materials}
                                                </p>
                                                <p className="text-[11px] text-gray-400">Materials</p>
                                            </div>
                                            <div>
                                                <p className="text-xl font-semibold text-amber-600">
                                                    {course.quizzes}
                                                </p>
                                                <p className="text-[11px] text-gray-400">Quizzes</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="mt-4 flex flex-wrap gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-3.5">
                                        {can.attendance && (
                                            <Link
                                                href={route('attendance.index', {
                                                    school_class_id: course.school_class_id,
                                                })}
                                                className="rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm ring-1 ring-gray-200 transition hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200"
                                            >
                                                Attendance
                                            </Link>
                                        )}
                                        {can.grades && (
                                            <Link
                                                href={route('grades.index', {
                                                    school_class_id: course.school_class_id,
                                                    subject_id: course.subject_id,
                                                })}
                                                className="rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm ring-1 ring-gray-200 transition hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200"
                                            >
                                                Grades
                                            </Link>
                                        )}
                                        {can.materials && (
                                            <Link
                                                href={route('materials.index', {
                                                    school_class_id: course.school_class_id,
                                                    subject_id: course.subject_id,
                                                })}
                                                className="rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm ring-1 ring-gray-200 transition hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200"
                                            >
                                                Materials
                                            </Link>
                                        )}
                                        {can.quizzes && (
                                            <Link
                                                href={route('quizzes.index', {
                                                    school_class_id: course.school_class_id,
                                                    subject_id: course.subject_id,
                                                })}
                                                className="rounded-full bg-white px-3.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm ring-1 ring-gray-200 transition hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200"
                                            >
                                                Quizzes
                                            </Link>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
