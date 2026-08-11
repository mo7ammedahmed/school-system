import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Guardian, PageProps, Student, User } from '@/types';

interface FormProps {
    student?: Student;
    guardians: Guardian[];
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
    mode: 'create' | 'edit';
}

export default function Form({
    student,
    guardians,
    userAccounts,
    mode,
}: FormProps) {
    const isEdit = mode === 'edit';
    const collecting = usePage<PageProps>().props.privacy?.national_id_collection ?? true;

    const { data, setData, post, patch, processing, errors } = useForm<{
        student_number: string;
        first_name: string;
        last_name: string;
        gender: string;
        date_of_birth: string;
        national_id: string;
        guardian_phone: string;
        address: string;
        status: string;
        parent_id: string;
        user_id: string;
    }>({
        student_number: student?.student_number ?? '',
        first_name: student?.first_name ?? '',
        last_name: student?.last_name ?? '',
        gender: student?.gender ?? '',
        date_of_birth: student?.date_of_birth ?? '',
        national_id: student?.national_id ?? '',
        guardian_phone: student?.guardian_phone ?? '',
        address: student?.address ?? '',
        status: student?.status ?? 'active',
        parent_id: student?.parent_id ? String(student.parent_id) : '',
        user_id: student?.user_id ? String(student.user_id) : '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit && student) {
            patch(route('students.update', student.id));
        } else {
            post(route('students.store'));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit ? 'Edit Student' : 'Add Student'}
                </h2>
            }
        >
            <Head title={isEdit ? 'Edit Student' : 'Add Student'} />

            <div className="py-12">
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="student_number"
                                        value="Student Number"
                                    />
                                    <TextInput
                                        id="student_number"
                                        type="text"
                                        value={data.student_number}
                                        onChange={(e) =>
                                            setData(
                                                'student_number',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full"
                                        autoFocus
                                    />
                                    <InputError
                                        message={errors.student_number}
                                        className="mt-2"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="status"
                                        value="Status"
                                    />
                                    <Select
                                        id="status"
                                        value={data.status}
                                        onChange={(e) =>
                                            setData('status', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    >
                                        <option value="active">Active</option>
                                        <option value="graduated">Graduated</option>
                                        <option value="transferred">Transferred</option>
                                        <option value="withdrawn">Withdrawn</option>
                                    </Select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="first_name"
                                        value="First Name"
                                    />
                                    <TextInput
                                        id="first_name"
                                        type="text"
                                        value={data.first_name}
                                        onChange={(e) =>
                                            setData('first_name', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
                                    <InputError
                                        message={errors.first_name}
                                        className="mt-2"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="last_name"
                                        value="Last Name"
                                    />
                                    <TextInput
                                        id="last_name"
                                        type="text"
                                        value={data.last_name}
                                        onChange={(e) =>
                                            setData('last_name', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
                                    <InputError
                                        message={errors.last_name}
                                        className="mt-2"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                <div>
                                    <InputLabel htmlFor="gender" value="Gender" />
                                    <Select
                                        id="gender"
                                        value={data.gender}
                                        onChange={(e) =>
                                            setData('gender', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    >
                                        <option value="">—</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                    </Select>
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="date_of_birth"
                                        value="Date of Birth"
                                    />
                                    <TextInput
                                        id="date_of_birth"
                                        type="date"
                                        value={data.date_of_birth}
                                        onChange={(e) =>
                                            setData(
                                                'date_of_birth',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full"
                                    />
                                </div>
                                <div>
                                    {collecting ? (
                                        <>
                                            <InputLabel
                                                htmlFor="national_id"
                                                value="National ID"
                                            />
                                            <TextInput
                                                id="national_id"
                                                type="text"
                                                value={data.national_id}
                                                onChange={(e) =>
                                                    setData(
                                                        'national_id',
                                                        e.target.value,
                                                    )
                                                }
                                                className="mt-1 block w-full"
                                            />
                                        </>
                                    ) : (
                                        <p className="mt-6 rounded-md bg-gray-50 px-3 py-2 text-xs text-gray-500">
                                            National ID collection is disabled
                                            (PDPL).
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="parent_id"
                                        value="Guardian"
                                    />
                                    <Select
                                        id="parent_id"
                                        value={data.parent_id}
                                        onChange={(e) =>
                                            setData('parent_id', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    >
                                        <option value="">—</option>
                                        {guardians.map((guardian) => (
                                            <option
                                                key={guardian.id}
                                                value={guardian.id}
                                            >
                                                {guardian.first_name}{' '}
                                                {guardian.last_name}
                                            </option>
                                        ))}
                                    </Select>
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="guardian_phone"
                                        value="Guardian Phone"
                                    />
                                    <TextInput
                                        id="guardian_phone"
                                        type="text"
                                        value={data.guardian_phone}
                                        onChange={(e) =>
                                            setData(
                                                'guardian_phone',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full"
                                    />
                                </div>
                            </div>

                            <div>
                                <InputLabel
                                    htmlFor="user_id"
                                    value="Linked User Account (optional)"
                                />
                                <Select
                                    id="user_id"
                                    value={data.user_id}
                                    onChange={(e) =>
                                        setData('user_id', e.target.value)
                                    }
                                    className="mt-1 block w-full"
                                >
                                    <option value="">None</option>
                                    {userAccounts.map((account) => (
                                        <option key={account.id} value={account.id}>
                                            {account.name} ({account.email})
                                        </option>
                                    ))}
                                </Select>
                                <InputError
                                    message={errors.user_id}
                                    className="mt-2"
                                />
                            </div>

                            <div>
                                <InputLabel htmlFor="address" value="Address" />
                                <textarea
                                    id="address"
                                    value={data.address}
                                    onChange={(e) =>
                                        setData('address', e.target.value)
                                    }
                                    rows={3}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>

                            <div className="flex items-center justify-end gap-4">
                                <Link
                                    href={route('students.index')}
                                    className="text-sm text-gray-600 hover:text-gray-900"
                                >
                                    Cancel
                                </Link>
                                <PrimaryButton disabled={processing}>
                                    {isEdit ? 'Update Student' : 'Create Student'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
