import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Pagination from '@/Components/Pagination';
import { router } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { CourseMaterial, PaginatedData } from '@/types';

interface LibraryProps {
    materials: PaginatedData<CourseMaterial>;
    filters: { subject_id: string };
    subjects: { id: number; name: string }[];
}

const typeStyles: Record<string, { badge: string; icon: string }> = {
    image: { badge: 'bg-purple-100 text-purple-700', icon: 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z' },
    video: { badge: 'bg-blue-100 text-blue-700', icon: 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z' },
    pdf: { badge: 'bg-red-100 text-red-700', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
    document: { badge: 'bg-gray-100 text-gray-700', icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
};

export default function Library({ materials, filters, subjects }: LibraryProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    My Materials
                </h2>
            }
        >
            <Head title="My Materials" />

            <div className="py-12">
                <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-4 flex items-end gap-4">
                        <div>
                            <label htmlFor="subject" className="block text-sm font-medium text-gray-700">
                                Subject
                            </label>
                            <select
                                id="subject"
                                value={filters.subject_id ?? ''}
                                onChange={(e) =>
                                    router.get(route('materials.library'), { subject_id: e.target.value }, {
                                        preserveState: true,
                                        replace: true,
                                    })
                                }
                                className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All subjects</option>
                                {subjects.map((s) => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="space-y-3">
                        {materials.data.map((material) => {
                            const style = typeStyles[material.file_type] ?? typeStyles.document;

                            return (
                                <div
                                    key={material.id}
                                    className="flex items-center gap-4 rounded-lg bg-white p-4 shadow-sm"
                                >
                                    <span className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-lg ${style.badge}`}>
                                        <svg className="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.8}>
                                            <path strokeLinecap="round" strokeLinejoin="round" d={style.icon} />
                                        </svg>
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium text-gray-900">{material.title}</p>
                                        <p className="truncate text-xs text-gray-500">
                                            {material.subject?.name} · {material.school_class?.name}
                                            {material.teacher && ` · ${material.teacher.first_name} ${material.teacher.last_name}`}
                                        </p>
                                    </div>
                                    <a
                                        href={route('materials.download', material.id)}
                                        className="inline-flex shrink-0 items-center gap-2 rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-500"
                                    >
                                        <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        Download
                                    </a>
                                </div>
                            );
                        })}

                        {materials.data.length === 0 && (
                            <div className="rounded-lg bg-white p-10 text-center shadow-sm">
                                <p className="text-sm text-gray-500">No materials published for your classes yet.</p>
                            </div>
                        )}

                        <div className="pt-2">
                            <Pagination links={materials.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
