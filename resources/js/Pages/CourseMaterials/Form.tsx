import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { Link, useForm } from '@inertiajs/react';
import { ChangeEvent, useMemo } from 'react';
import { ClassSubjectPair } from '@/types';

interface FormProps {
    mode: 'create' | 'edit';
    material?: {
        id: number;
        title: string;
        description?: string | null;
        school_class_id: number;
        subject_id: number;
        semester_id?: number | null;
        file_name: string;
        file_type: string;
    };
    pairs: ClassSubjectPair[];
    semesters: { id: number; name: string }[];
}

export default function Form({ mode, material, pairs, semesters }: FormProps) {
    const isEdit = mode === 'edit';

    const initialClassId = material?.school_class_id ?? pairs[0]?.school_class_id ?? '';

    const { data, setData, post, put, processing, errors } = useForm<{
        title: string;
        description: string;
        school_class_id: number | string;
        subject_id: number | string;
        semester_id: number | string;
        file: File | null;
    }>({
        title: material?.title ?? '',
        description: material?.description ?? '',
        school_class_id: initialClassId,
        subject_id: material?.subject_id ?? '',
        semester_id: material?.semester_id ?? '',
        file: null,
    });

    const classOptions = useMemo(
        () =>
            pairs
                .filter((p, i, arr) => arr.findIndex((x) => x.school_class_id === p.school_class_id) === i)
                .map((p) => ({ id: p.school_class_id, name: p.class_name })),
        [pairs],
    );

    const subjectOptions = useMemo(
        () =>
            pairs
                .filter((p) => Number(p.school_class_id) === Number(data.school_class_id))
                .filter((p, i, arr) => arr.findIndex((x) => x.subject_id === p.subject_id) === i)
                .map((p) => ({ id: p.subject_id, name: p.subject_name })),
        [pairs, data.school_class_id],
    );

    const onFileChange = (e: ChangeEvent<HTMLInputElement>) => {
        setData('file', e.target.files?.[0] ?? null);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        // The form's own data already carries the file; Inertia switches to
        // FormData automatically when a File is present.
        if (isEdit && material) {
            put(route('materials.update', material.id), { forceFormData: true });
        } else {
            post(route('materials.store'), { forceFormData: true });
        }
    };

    return (
        <form onSubmit={submit} className="rounded-lg bg-white p-6 shadow-sm sm:p-8" encType="multipart/form-data">
            <div className="grid grid-cols-1 gap-6">
                <div>
                    <InputLabel htmlFor="title" value="Title" />
                    <input
                        id="title"
                        type="text"
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="e.g. Chapter 3 — Photosynthesis notes"
                    />
                    <InputError message={errors.title} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="description" value="Description (optional)" />
                    <textarea
                        id="description"
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        rows={2}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <InputError message={errors.description} className="mt-2" />
                </div>

                <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <InputLabel htmlFor="school_class_id" value="Class" />
                        <select
                            id="school_class_id"
                            value={data.school_class_id}
                            onChange={(e) => {
                                setData('school_class_id', e.target.value);
                                setData('subject_id', '');
                            }}
                            className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            {classOptions.map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                        <InputError message={errors.school_class_id} className="mt-2" />
                    </div>

                    <div>
                        <InputLabel htmlFor="subject_id" value="Subject" />
                        <select
                            id="subject_id"
                            value={data.subject_id}
                            onChange={(e) => setData('subject_id', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Select subject</option>
                            {subjectOptions.map((s) => (
                                <option key={s.id} value={s.id}>{s.name}</option>
                            ))}
                        </select>
                        <InputError message={errors.subject_id} className="mt-2" />
                    </div>

                    <div>
                        <InputLabel htmlFor="semester_id" value="Semester (optional)" />
                        <select
                            id="semester_id"
                            value={data.semester_id}
                            onChange={(e) => setData('semester_id', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">No semester</option>
                            {semesters.map((s) => (
                                <option key={s.id} value={s.id}>{s.name}</option>
                            ))}
                        </select>
                        <InputError message={errors.semester_id} className="mt-2" />
                    </div>
                </div>

                <div>
                    <InputLabel htmlFor="file" value={isEdit ? 'Replace file (optional)' : 'File'} />
                    <input
                        id="file"
                        type="file"
                        onChange={onFileChange}
                        accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.ogg,.mov,.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx"
                        className="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:uppercase file:tracking-widest file:text-white file:transition hover:file:bg-indigo-500"
                    />
                    <p className="mt-1 text-xs text-gray-400">
                        Images, videos, PDFs and Office documents up to 8 MB.
                    </p>
                    {isEdit && material && !data.file && (
                        <p className="mt-1 text-xs text-gray-500">
                            Current file: <span className="font-medium">{material.file_name}</span> ({material.file_type})
                        </p>
                    )}
                    <InputError message={errors.file} className="mt-2" />
                </div>

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>
                        {isEdit ? 'Save changes' : 'Upload'}
                    </PrimaryButton>
                    <Link
                        href={route('materials.index')}
                        className="text-sm font-medium text-gray-600 hover:text-gray-500"
                    >
                        Cancel
                    </Link>
                </div>
            </div>
        </form>
    );
}
