import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Form from '@/Pages/CourseMaterials/Form';
import { Head } from '@inertiajs/react';
import { ClassSubjectPair, CourseMaterial } from '@/types';

interface EditProps {
    material: CourseMaterial;
    pairs: ClassSubjectPair[];
    semesters: { id: number; name: string }[];
}

export default function Edit({ material, pairs, semesters }: EditProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Edit Material
                </h2>
            }
        >
            <Head title="Edit Material" />

            <div className="py-12">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <Form mode="edit" material={material} pairs={pairs} semesters={semesters} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
