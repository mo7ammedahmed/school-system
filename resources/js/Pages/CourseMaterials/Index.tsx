import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import { Link, router } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { CourseMaterial, PaginatedData } from '@/types';

interface IndexProps {
    materials: PaginatedData<CourseMaterial>;
    filters: { school_class_id: string; subject_id: string };
    classes: { id: number; name: string }[];
    subjects: { id: number; name: string }[];
}

const typeBadge: Record<string, string> = {
    image: 'bg-purple-100 text-purple-700',
    video: 'bg-blue-100 text-blue-700',
    pdf: 'bg-red-100 text-red-700',
    document: 'bg-gray-100 text-gray-700',
};

export default function Index({
    materials,
    filters,
    classes,
    subjects,
}: IndexProps) {
    const applyFilter = (key: 'school_class_id' | 'subject_id', value: string) => {
        router.get(route('materials.index'), { [key]: value }, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Course Materials
                </h2>
            }
        >
            <Head title="Course Materials" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-4 flex flex-wrap items-end gap-4">
                        <div>
                            <label htmlFor="class" className="block text-sm font-medium text-gray-700">
                                Class
                            </label>
                            <select
                                id="class"
                                value={filters.school_class_id ?? ''}
                                onChange={(e) => applyFilter('school_class_id', e.target.value)}
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All classes</option>
                                {classes.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="subject" className="block text-sm font-medium text-gray-700">
                                Subject
                            </label>
                            <select
                                id="subject"
                                value={filters.subject_id ?? ''}
                                onChange={(e) => applyFilter('subject_id', e.target.value)}
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All subjects</option>
                                {subjects.map((s) => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </select>
                        </div>
                        <Link
                            href={route('materials.create')}
                            className="ml-auto inline-flex items-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            Upload
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Title</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Class / Subject</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Type</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">File</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {materials.data.map((material) => (
                                    <tr key={material.id}>
                                        <td className="px-6 py-4">
                                            <p className="text-sm font-medium text-gray-900">{material.title}</p>
                                            {material.description && (
                                                <p className="mt-0.5 max-w-md truncate text-xs text-gray-500">{material.description}</p>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {material.school_class?.name ?? '—'}
                                            <span className="block text-xs text-gray-400">{material.subject?.name ?? ''}</span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${typeBadge[material.file_type] ?? typeBadge.document}`}>
                                                {material.file_type}
                                            </span>
                                        </td>
                                        <td className="max-w-[220px] truncate px-6 py-4 text-sm text-gray-500" title={material.file_name}>
                                            {material.file_name}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <span className="inline-flex items-center gap-3">
                                                <a
                                                    href={route('materials.download', material.id)}
                                                    className="font-medium text-indigo-600 hover:text-indigo-500"
                                                >
                                                    Download
                                                </a>
                                                <Link href={route('materials.edit', material.id)} className="font-medium text-gray-600 hover:text-gray-500">
                                                    Edit
                                                </Link>
                                                <button
                                                    onClick={() => {
                                                        if (confirm(`Delete "${material.title}"? The file will be removed.`)) {
                                                            router.delete(route('materials.destroy', material.id));
                                                        }
                                                    }}
                                                    className="font-medium text-red-600 hover:text-red-500"
                                                >
                                                    Delete
                                                </button>
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                                {materials.data.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-6 py-10 text-center text-sm text-gray-500">
                                            No materials yet. Upload your first file.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={materials.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
