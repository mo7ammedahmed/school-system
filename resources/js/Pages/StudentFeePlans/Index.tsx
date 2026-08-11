import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { Head, router, useForm } from '@inertiajs/react';
import { FeePlan, PaginatedData, Semester, Student, StudentFeePlan } from '@/types';
import { FormEvent } from 'react';

interface IndexProps {
    assignments: PaginatedData<StudentFeePlan>;
    filters: { student_id: string; semester_id: string };
    students: Student[];
    feePlans: Pick<FeePlan, 'id' | 'name' | 'amount'>[];
    semesters: Semester[];
}

export default function Index({
    assignments,
    filters,
    students,
    feePlans,
    semesters,
}: IndexProps) {
    const { data, setData, post, errors, processing } = useForm({
        student_id: '',
        fee_plan_id: '',
        semester_id: '',
        due_date: '',
    });

    const assign = (e: FormEvent) => {
        e.preventDefault();
        post(route('student-fee-plans.store'), {
            preserveScroll: true,
            onSuccess: () =>
                setData({
                    student_id: '',
                    fee_plan_id: '',
                    semester_id: '',
                    due_date: '',
                }),
        });
    };

    const remove = (assignment: StudentFeePlan) => {
        if (
            confirm(
                'Remove this assignment? Unpaid invoices for it will be voided.',
            )
        ) {
            router.delete(
                route('student-fee-plans.destroy', assignment.id),
            );
        }
    };

    const applyFilter = (key: 'student_id' | 'semester_id', value: string) => {
        router.get(route('student-fee-plans.index'), { [key]: value }, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Fee Plan Assignments
                </h2>
            }
        >
            <Head title="Fee Plan Assignments" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-6 bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 className="text-base font-semibold text-gray-800">
                            Assign a fee plan
                        </h3>
                        <form
                            onSubmit={assign}
                            className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5"
                        >
                            <div>
                                <InputLabel htmlFor="student_id" value="Student" />
                                <Select
                                    id="student_id"
                                    value={data.student_id}
                                    onChange={(e) =>
                                        setData('student_id', e.target.value)
                                    }
                                    className="mt-1 w-full"
                                    required
                                >
                                    <option value="">Select…</option>
                                    {students.map((student) => (
                                        <option
                                            key={student.id}
                                            value={student.id}
                                        >
                                            {student.first_name} {student.last_name} ({student.student_number})
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.student_id} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="fee_plan_id" value="Fee plan" />
                                <Select
                                    id="fee_plan_id"
                                    value={data.fee_plan_id}
                                    onChange={(e) =>
                                        setData('fee_plan_id', e.target.value)
                                    }
                                    className="mt-1 w-full"
                                    required
                                >
                                    <option value="">Select…</option>
                                    {feePlans.map((plan) => (
                                        <option key={plan.id} value={plan.id}>
                                            {plan.name} ({Number(plan.amount).toLocaleString('en-US')} SAR)
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.fee_plan_id} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="semester_id" value="Semester" />
                                <Select
                                    id="semester_id"
                                    value={data.semester_id}
                                    onChange={(e) =>
                                        setData('semester_id', e.target.value)
                                    }
                                    className="mt-1 w-full"
                                    required
                                >
                                    <option value="">Select…</option>
                                    {semesters.map((semester) => (
                                        <option
                                            key={semester.id}
                                            value={semester.id}
                                        >
                                            {semester.name} ({semester.academic_year?.name})
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.semester_id} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="due_date" value="Due date" />
                                <TextInput
                                    id="due_date"
                                    type="date"
                                    value={data.due_date}
                                    onChange={(e) =>
                                        setData('due_date', e.target.value)
                                    }
                                    className="mt-1 w-full"
                                />
                            </div>
                            <div className="flex items-end">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="inline-flex w-full items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500 disabled:opacity-50"
                                >
                                    Assign
                                </button>
                            </div>
                        </form>
                    </div>

                    <div className="mb-4 flex items-end gap-4">
                        <div>
                            <InputLabel htmlFor="filter_student" value="Student" />
                            <Select
                                id="filter_student"
                                value={filters.student_id ?? ''}
                                onChange={(e) =>
                                    applyFilter('student_id', e.target.value)
                                }
                                className="mt-1"
                            >
                                <option value="">All students</option>
                                {students.map((student) => (
                                    <option key={student.id} value={student.id}>
                                        {student.first_name} {student.last_name}
                                    </option>
                                ))}
                            </Select>
                        </div>
                        <div>
                            <InputLabel htmlFor="filter_semester" value="Semester" />
                            <Select
                                id="filter_semester"
                                value={filters.semester_id ?? ''}
                                onChange={(e) =>
                                    applyFilter('semester_id', e.target.value)
                                }
                                className="mt-1"
                            >
                                <option value="">All semesters</option>
                                {semesters.map((semester) => (
                                    <option key={semester.id} value={semester.id}>
                                        {semester.name}
                                    </option>
                                ))}
                            </Select>
                        </div>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Student
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Fee plan
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Semester
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Amount
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Due date
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {assignments.data.map((assignment) => (
                                    <tr key={assignment.id}>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                            {assignment.student?.first_name}{' '}
                                            {assignment.student?.last_name}
                                            <span className="block text-xs text-gray-400">
                                                {assignment.student?.student_number}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {assignment.fee_plan?.name}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {assignment.semester?.name}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                            {Number(assignment.amount).toLocaleString('en-US')} SAR
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {assignment.due_date ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <button
                                                onClick={() =>
                                                    remove(assignment)
                                                }
                                                className="font-medium text-red-600 hover:text-red-500"
                                            >
                                                Remove
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {assignments.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No assignments found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={assignments.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
