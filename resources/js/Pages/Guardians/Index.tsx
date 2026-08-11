import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputLabel from '@/Components/InputLabel';
import Pagination from '@/Components/Pagination';
import TextInput from '@/Components/TextInput';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Guardian, PageProps, PaginatedData } from '@/types';

interface IndexProps {
    guardians: PaginatedData<Guardian>;
    filters: { search: string };
}

export default function Index({ guardians, filters }: IndexProps) {
    const collecting = usePage<PageProps>().props.privacy?.national_id_collection ?? true;
    const { data, setData, get } = useForm({
        search: filters.search ?? '',
    });

    const applyFilters = () => {
        get(route('guardians.index'), {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (guardian: Guardian) => {
        if (confirm(`Delete guardian ${guardian.full_name}?`)) {
            router.delete(route('guardians.destroy', guardian.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Guardians
                </h2>
            }
        >
            <Head title="Guardians" />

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
                                    onChange={(e) => setData('search', e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                                    className="mt-1 w-full"
                                    placeholder="Name, phone or email…"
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
                            href={route('guardians.create')}
                            className="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500"
                        >
                            Add Guardian
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Guardian
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Contact
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Children
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Login
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {guardians.data.map((guardian) => (
                                    <tr key={guardian.id}>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <p className="text-sm font-medium text-gray-900">
                                                {guardian.full_name}
                                            </p>
                                            {collecting && guardian.national_id && (
                                                <p className="text-xs text-gray-400">
                                                    {guardian.national_id}
                                                </p>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {guardian.phone ? (
                                                <>
                                                    {guardian.phone}
                                                    <span className="block text-xs text-gray-400">
                                                        {guardian.email ?? ''}
                                                    </span>
                                                </>
                                            ) : (
                                                guardian.email ?? '—'
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span
                                                className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                    (guardian.students_count ?? 0) > 0
                                                        ? 'bg-emerald-100 text-emerald-700'
                                                        : 'bg-gray-100 text-gray-500'
                                                }`}
                                            >
                                                {guardian.students_count ?? 0} child
                                                {(guardian.students_count ?? 0) === 1 ? '' : 'ren'}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {guardian.user ? (
                                                <span className="inline-flex items-center gap-1.5">
                                                    <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                                                    {guardian.user.name}
                                                </span>
                                            ) : (
                                                <span className="text-gray-400">—</span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <Link
                                                href={route('guardians.edit', guardian.id)}
                                                className="font-medium text-indigo-600 hover:text-indigo-500"
                                            >
                                                Edit
                                            </Link>
                                            <span className="mx-2 text-gray-300">|</span>
                                            <button
                                                onClick={() => destroy(guardian)}
                                                className="font-medium text-red-600 hover:text-red-500"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {guardians.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No guardians found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={guardians.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
