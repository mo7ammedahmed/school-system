import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { AcademicYear, PaginatedData, SchoolClass } from '@/types';

interface IndexProps {
    classes: PaginatedData<SchoolClass>;
    filters: { search: string; academic_year_id: string };
    academicYears: AcademicYear[];
}

export default function Index({
    classes,
    filters,
    academicYears,
}: IndexProps) {
    const { data, setData, get } = useForm({
        search: filters.search ?? '',
        academic_year_id: filters.academic_year_id ?? '',
    });

    const applyFilters = () => {
        get(route('classes.index'), {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (schoolClass: SchoolClass) => {
        if (confirm(`Delete class ${schoolClass.name}?`)) {
            router.delete(route('classes.destroy', schoolClass.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Classes
                </h2>
            }
        >
            <Head title="Classes" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-4 flex items-end justify-between gap-4">
                        <div className="flex flex-1 items-end gap-4">
                            <div className="flex-1">
                                <InputLabel htmlFor="search" value="Search" />
                                <TextInput
                                    id="search"
                                    type="text"
                                    value={data.search}
                                    onChange={(e) =>
                                        setData('search', e.target.value)
                                    }
                                    onKeyDown={(e) =>
                                        e.key === 'Enter' && applyFilters()
                                    }
                                    className="mt-1 w-full"
                                    placeholder="Class name…"
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="academic_year_id"
                                    value="Academic Year"
                                />
                                <Select
                                    id="academic_year_id"
                                    value={data.academic_year_id}
                                    onChange={(e) => {
                                        setData(
                                            'academic_year_id',
                                            e.target.value,
                                        );
                                        router.get(
                                            route('classes.index'),
                                            {
                                                academic_year_id:
                                                    e.target.value,
                                            },
                                            {
                                                preserveState: true,
                                                replace: true,
                                            },
                                        );
                                    }}
                                    className="mt-1"
                                >
                                    <option value="">All years</option>
                                    {academicYears.map((year) => (
                                        <option key={year.id} value={year.id}>
                                            {year.name}
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            <button
                                onClick={applyFilters}
                                className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                            >
                                Search
                            </button>
                        </div>

                        <Link
                            href={route('classes.create')}
                            className="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500"
                        >
                            Add Class
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Name
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Grade Level
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Room
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Capacity
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Year
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {classes.data.map((schoolClass) => (
                                    <tr key={schoolClass.id}>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                            {schoolClass.name}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {schoolClass.grade_level ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {schoolClass.room ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {schoolClass.capacity}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {schoolClass.academic_year?.name ??
                                                '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <Link
                                                href={route(
                                                    'classes.edit',
                                                    schoolClass.id,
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
                                                    destroy(schoolClass)
                                                }
                                                className="font-medium text-red-600 hover:text-red-500"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {classes.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No classes found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={classes.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
