import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { Enrollment, SchoolClass, Semester, Student } from '@/types';

interface FormProps {
    enrollment?: Enrollment;
    students: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>[];
    classes: SchoolClass[];
    semesters: Semester[];
    mode: 'create' | 'edit';
}

export default function Form({
    enrollment,
    students,
    classes,
    semesters,
    mode,
}: FormProps) {
    const isEdit = mode === 'edit';

    const { data, setData, post, patch, processing, errors } = useForm<{
        student_id: string;
        school_class_id: string;
        semester_id: string;
        enrolled_at: string;
        status: string;
    }>({
        student_id: enrollment ? String(enrollment.student_id) : '',
        school_class_id: enrollment ? String(enrollment.school_class_id) : '',
        semester_id: enrollment ? String(enrollment.semester_id) : '',
        enrolled_at: enrollment?.enrolled_at ?? '',
        status: enrollment?.status ?? 'active',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit && enrollment) {
            patch(route('enrollments.update', enrollment.id));
        } else {
            post(route('enrollments.store'));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit ? 'Edit Enrollment' : 'Add Enrollment'}
                </h2>
            }
        >
            <Head title={isEdit ? 'Edit Enrollment' : 'Add Enrollment'} />

            <div className="py-12">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <form onSubmit={submit} className="space-y-6">
                            <div>
                                <InputLabel htmlFor="student_id" value="Student" />
                                <Select
                                    id="student_id"
                                    value={data.student_id}
                                    onChange={(e) =>
                                        setData('student_id', e.target.value)
                                    }
                                    className="mt-1 block w-full"
                                    disabled={isEdit}
                                >
                                    <option value="">Select a student…</option>
                                    {students.map((student) => (
                                        <option key={student.id} value={student.id}>
                                            {student.first_name} {student.last_name}{' '}
                                            ({student.student_number})
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.student_id} className="mt-2" />
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="school_class_id"
                                        value="Class"
                                    />
                                    <Select
                                        id="school_class_id"
                                        value={data.school_class_id}
                                        onChange={(e) =>
                                            setData(
                                                'school_class_id',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full"
                                    >
                                        <option value="">Select a class…</option>
                                        {classes.map((schoolClass) => (
                                            <option
                                                key={schoolClass.id}
                                                value={schoolClass.id}
                                            >
                                                {schoolClass.name}
                                            </option>
                                        ))}
                                    </Select>
                                    <InputError
                                        message={errors.school_class_id}
                                        className="mt-2"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="semester_id"
                                        value="Semester"
                                    />
                                    <Select
                                        id="semester_id"
                                        value={data.semester_id}
                                        onChange={(e) =>
                                            setData('semester_id', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                        disabled={isEdit}
                                    >
                                        <option value="">Select a semester…</option>
                                        {semesters.map((semester) => (
                                            <option
                                                key={semester.id}
                                                value={semester.id}
                                            >
                                                {semester.name} (
                                                {semester.academic_year?.name})
                                            </option>
                                        ))}
                                    </Select>
                                    <InputError
                                        message={errors.semester_id}
                                        className="mt-2"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="enrolled_at"
                                        value="Enrolled On"
                                    />
                                    <TextInput
                                        id="enrolled_at"
                                        type="date"
                                        value={data.enrolled_at}
                                        onChange={(e) =>
                                            setData('enrolled_at', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
                                </div>
                                <div>
                                    <InputLabel htmlFor="status" value="Status" />
                                    <Select
                                        id="status"
                                        value={data.status}
                                        onChange={(e) =>
                                            setData('status', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    >
                                        <option value="active">Active</option>
                                        <option value="withdrawn">Withdrawn</option>
                                        <option value="completed">Completed</option>
                                    </Select>
                                </div>
                            </div>

                            <div className="flex items-center justify-end gap-4">
                                <Link
                                    href={route('enrollments.index')}
                                    className="text-sm text-gray-600 hover:text-gray-900"
                                >
                                    Cancel
                                </Link>
                                <PrimaryButton disabled={processing}>
                                    {isEdit
                                        ? 'Update Enrollment'
                                        : 'Create Enrollment'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
