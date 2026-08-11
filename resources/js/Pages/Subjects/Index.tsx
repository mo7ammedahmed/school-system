import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import TextInput from '@/Components/TextInput';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { PaginatedData, Subject } from '@/types';

interface IndexProps {
    subjects: PaginatedData<Subject>;
    filters: { search: string };
}

export default function Index({ subjects, filters }: IndexProps) {
    const { data, setData, get } = useForm({
        search: filters.search ?? '',
    });

    const applyFilters = () => {
        get(route('subjects.index'), {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (subject: Subject) => {
        if (confirm(`Delete subject ${subject.name}?`)) {
            router.delete(route('subjects.destroy', subject.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Subjects
                </h2>
            }
        >
            <Head title="Subjects" />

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
                                    placeholder="Name or code…"
                                />
                            </div>
                            <button
                                onClick={applyFilters}
                                className="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700"
                            >
                                Search
                            </button>
                        </div>

                        <Link
                            href={route('subjects.create')}
                            className="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500"
                        >
                            Add Subject
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Code
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Name
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Description
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {subjects.data.map((subject) => (
                                    <tr key={subject.id}>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                            {subject.code}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {subject.name}
                                        </td>
                                        <td className="px-6 py-4 text-sm text-gray-500">
                                            {subject.description ?? '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <Link
                                                href={route(
                                                    'subjects.edit',
                                                    subject.id,
                                                )}
                                                className="font-medium text-indigo-600 hover:text-indigo-500"
                                            >
                                                Edit
                                            </Link>
                                            <span className="mx-2 text-gray-300">
                                                |
                                            </span>
                                            <button
                                                onClick={() => destroy(subject)}
                                                className="font-medium text-red-600 hover:text-red-500"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {subjects.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No subjects found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={subjects.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
