import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import Select from '@/Components/Select';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Enrollment, PaginatedData, SchoolClass, Semester } from '@/types';

type EnrollmentStudent = {
    id: number;
    first_name: string;
    last_name: string;
    student_number: string;
};

type EnrollmentRow = Enrollment & {
    student?: EnrollmentStudent;
    school_class?: Pick<SchoolClass, 'name'>;
    semester?: Semester;
};

interface IndexProps {
    enrollments: PaginatedData<EnrollmentRow>;
    filters: { semester_id: string; school_class_id: string; status: string };
    semesters: Semester[];
    classes: SchoolClass[];
}

export default function Index({
    enrollments,
    filters,
    semesters,
    classes,
}: IndexProps) {
    const { data, setData } = useForm({
        semester_id: filters.semester_id ?? '',
        school_class_id: filters.school_class_id ?? '',
        status: filters.status ?? '',
    });

    const apply = (key: 'semester_id' | 'school_class_id' | 'status', value: string) => {
        setData(key, value);
        router.get(route('enrollments.index'), { [key]: value }, {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (enrollment: Enrollment) => {
        if (confirm('Delete this enrollment?')) {
            router.delete(route('enrollments.destroy', enrollment.id));
        }
    };

    const statusBadge: Record<string, string> = {
        active: 'bg-green-100 text-green-800',
        withdrawn: 'bg-gray-100 text-gray-700',
        completed: 'bg-blue-100 text-blue-800',
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Enrollments
                </h2>
            }
        >
            <Head title="Enrollments" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-4 flex items-end justify-between gap-4">
                        <div className="flex flex-1 flex-wrap items-end gap-4">
                            <div>
                                <InputLabel htmlFor="semester_id" value="Semester" />
                                <Select
                                    id="semester_id"
                                    value={data.semester_id}
                                    onChange={(e) =>
                                        apply('semester_id', e.target.value)
                                    }
                                    className="mt-1"
                                >
                                    <option value="">All semesters</option>
                                    {semesters.map((semester) => (
                                        <option key={semester.id} value={semester.id}>
                                            {semester.name} ({semester.academic_year?.name})
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            <div>
                                <InputLabel htmlFor="school_class_id" value="Class" />
                                <Select
                                    id="school_class_id"
                                    value={data.school_class_id}
                                    onChange={(e) =>
                                        apply('school_class_id', e.target.value)
                                    }
                                    className="mt-1"
                                >
                                    <option value="">All classes</option>
                                    {classes.map((schoolClass) => (
                                        <option key={schoolClass.id} value={schoolClass.id}>
                                            {schoolClass.name}
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            <div>
                                <InputLabel htmlFor="status" value="Status" />
                                <Select
                                    id="status"
                                    value={data.status}
                                    onChange={(e) =>
                                        apply('status', e.target.value)
                                    }
                                    className="mt-1"
                                >
                                    <option value="">All statuses</option>
                                    <option value="active">Active</option>
                                    <option value="withdrawn">Withdrawn</option>
                                    <option value="completed">Completed</option>
                                </Select>
                            </div>
                        </div>

                        <Link
                            href={route('enrollments.create')}
                            className="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500"
                        >
                            Add Enrollment
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Student
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Class
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Semester
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Enrolled
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Status
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {enrollments.data.map((enrollment) => (
                                    <tr key={enrollment.id}>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                            {enrollment.student?.first_name}{' '}
                                            {enrollment.student?.last_name}
                                            <span className="block text-xs text-gray-400">
                                                {enrollment.student?.student_number}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {enrollment.school_class?.name}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {enrollment.semester?.name}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {enrollment.enrolled_at ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span
                                                className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${statusBadge[enrollment.status] ?? 'bg-gray-100 text-gray-700'}`}
                                            >
                                                {enrollment.status}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <Link
                                                href={route(
                                                    'enrollments.edit',
                                                    enrollment.id,
                                                )}
                                                className="font-medium text-indigo-600 hover:text-indigo-500"
                                            >
                                                Edit
                                            </Link>
                                            <span className="mx-2 text-gray-300">
                                                |
                                            </span>
                                            <button
                                                onClick={() =>
                                                    destroy(enrollment)
                                                }
                                                className="font-medium text-red-600 hover:text-red-500"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {enrollments.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No enrollments found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={enrollments.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
