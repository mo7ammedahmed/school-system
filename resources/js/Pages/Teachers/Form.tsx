import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { Teacher, User } from '@/types';

interface FormProps {
    teacher?: Teacher;
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
    mode: 'create' | 'edit';
}

export default function Form({ teacher, userAccounts, mode }: FormProps) {
    const isEdit = mode === 'edit';

    const { data, setData, post, patch, processing, errors } = useForm({
        employee_number: teacher?.employee_number ?? '',
        first_name: teacher?.first_name ?? '',
        last_name: teacher?.last_name ?? '',
        phone: teacher?.phone ?? '',
        email: teacher?.email ?? '',
        specialization: teacher?.specialization ?? '',
        hire_date: teacher?.hire_date ?? '',
        user_id: teacher?.user_id ? String(teacher.user_id) : '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit && teacher) {
            patch(route('teachers.update', teacher.id));
        } else {
            post(route('teachers.store'));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit ? 'Edit Teacher' : 'Add Teacher'}
                </h2>
            }
        >
            <Head title={isEdit ? 'Edit Teacher' : 'Add Teacher'} />

            <div className="py-12">
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="employee_number"
                                        value="Employee Number"
                                    />
                                    <TextInput
                                        id="employee_number"
                                        type="text"
                                        value={data.employee_number}
                                        onChange={(e) =>
                                            setData(
                                                'employee_number',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full"
                                        autoFocus
                                    />
                                    <InputError
                                        message={errors.employee_number}
                                        className="mt-2"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="specialization"
                                        value="Specialization"
                                    />
                                    <TextInput
                                        id="specialization"
                                        type="text"
                                        value={data.specialization}
                                        onChange={(e) =>
                                            setData(
                                                'specialization',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full"
                                    />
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

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="phone" value="Phone" />
                                    <TextInput
                                        id="phone"
                                        type="text"
                                        value={data.phone}
                                        onChange={(e) =>
                                            setData('phone', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
                                </div>
                                <div>
                                    <InputLabel htmlFor="email" value="Email" />
                                    <TextInput
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
                                    <InputError
                                        message={errors.email}
                                        className="mt-2"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel
                                        htmlFor="hire_date"
                                        value="Hire Date"
                                    />
                                    <TextInput
                                        id="hire_date"
                                        type="date"
                                        value={data.hire_date}
                                        onChange={(e) =>
                                            setData('hire_date', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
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
                                            <option
                                                key={account.id}
                                                value={account.id}
                                            >
                                                {account.name} ({account.email})
                                            </option>
                                        ))}
                                    </Select>
                                    <InputError
                                        message={errors.user_id}
                                        className="mt-2"
                                    />
                                </div>
                            </div>

                            <div className="flex items-center justify-end gap-4">
                                <Link
                                    href={route('teachers.index')}
                                    className="text-sm text-gray-600 hover:text-gray-900"
                                >
                                    Cancel
                                </Link>
                                <PrimaryButton disabled={processing}>
                                    {isEdit ? 'Update Teacher' : 'Create Teacher'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
