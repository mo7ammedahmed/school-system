import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Form from '@/Pages/CourseMaterials/Form';
import { Head } from '@inertiajs/react';
import { ClassSubjectPair } from '@/types';

interface CreateProps {
    pairs: ClassSubjectPair[];
    semesters: { id: number; name: string }[];
}

export default function Create({ pairs, semesters }: CreateProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Upload Material
                </h2>
            }
        >
            <Head title="Upload Material" />

            <div className="py-12">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <Form mode="create" pairs={pairs} semesters={semesters} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
