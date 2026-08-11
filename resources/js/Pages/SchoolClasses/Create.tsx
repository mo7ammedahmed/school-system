import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { AcademicYear } from '@/types';

interface CreateProps {
    academicYears: AcademicYear[];
}

export default function Create({ academicYears }: CreateProps) {
    const { data, setData, post, processing, errors } = useForm({
        academic_year_id: '',
        name: '',
        grade_level: '',
        room: '',
        capacity: '30',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('classes.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Add Class
                </h2>
            }
        >
            <Head title="Add Class" />

            <div className="py-12">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <form onSubmit={submit} className="space-y-6">
                            <div>
                                <InputLabel
                                    htmlFor="academic_year_id"
                                    value="Academic Year"
                                />
                                <Select
                                    id="academic_year_id"
                                    value={data.academic_year_id}
                                    onChange={(e) =>
                                        setData(
                                            'academic_year_id',
                                            e.target.value,
                                        )
                                    }
                                    className="mt-1 block w-full"
                                >
                                    <option value="">Select a year…</option>
                                    {academicYears.map((year) => (
                                        <option key={year.id} value={year.id}>
                                            {year.name}
                                        </option>
                                    ))}
                                </Select>
                                <InputError
                                    message={errors.academic_year_id}
                                    className="mt-2"
                                />
                            </div>

                            <div>
                                <InputLabel htmlFor="name" value="Class Name" />
                                <TextInput
                                    id="name"
                                    type="text"
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                    className="mt-1 block w-full"
                                    placeholder="e.g. Grade 5-A"
                                    autoFocus
                                />
                                <InputError message={errors.name} className="mt-2" />
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                <div>
                                    <InputLabel
                                        htmlFor="grade_level"
                                        value="Grade Level"
                                    />
                                    <TextInput
                                        id="grade_level"
                                        type="text"
                                        value={data.grade_level}
                                        onChange={(e) =>
                                            setData('grade_level', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                        placeholder="Grade 5"
                                    />
                                </div>
                                <div>
                                    <InputLabel htmlFor="room" value="Room" />
                                    <TextInput
                                        id="room"
                                        type="text"
                                        value={data.room}
                                        onChange={(e) =>
                                            setData('room', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                        placeholder="B-201"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="capacity"
                                        value="Capacity"
                                    />
                                    <TextInput
                                        id="capacity"
                                        type="number"
                                        value={data.capacity}
                                        onChange={(e) =>
                                            setData('capacity', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
                                    <InputError
                                        message={errors.capacity}
                                        className="mt-2"
                                    />
                                </div>
                            </div>

                            <div className="flex items-center justify-end gap-4">
                                <Link
                                    href={route('classes.index')}
                                    className="text-sm text-gray-600 hover:text-gray-900"
                                >
                                    Cancel
                                </Link>
                                <PrimaryButton disabled={processing}>
                                    Create Class
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
