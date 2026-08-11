import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Form from '@/Pages/Quizzes/Form';
import { Head } from '@inertiajs/react';
import { ClassSubjectPair, Quiz } from '@/types';

interface EditProps {
    quiz: Quiz;
    pairs: ClassSubjectPair[];
    semesters: { id: number; name: string }[];
}

export default function Edit({ quiz, pairs, semesters }: EditProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Edit Quiz
                </h2>
            }
        >
            <Head title="Edit Quiz" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <Form mode="edit" quiz={quiz} pairs={pairs} semesters={semesters} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
