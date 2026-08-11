import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, router, useForm } from '@inertiajs/react';

interface Assignment {
    id: number;
    school_class: { id: number; name: string };
    subject: { id: number; name: string; code?: string | null };
    teacher?: { id: number; first_name: string; last_name: string } | null;
}

interface Option {
    id: number;
    name: string;
    code?: string | null;
    first_name?: string;
    last_name?: string;
}

interface IndexProps {
    assignments: Assignment[];
    filters: { school_class_id?: string | null };
    classes: Option[];
    subjects: Option[];
    teachers: Option[];
}

const selectClass =
    'mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

export default function Index({ assignments, filters, classes, subjects, teachers }: IndexProps) {
    const { data, setData, post, processing, errors } = useForm({
        school_class_id: '',
        subject_id: '',
        teacher_id: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('class-subjects.store'), {
            onSuccess: () => {
                setData({ school_class_id: '', subject_id: '', teacher_id: '' });
            },
        });
    };

    const remove = (assignment: Assignment) => {
        if (
            confirm(
                `Remove ${assignment.subject.name} from ${assignment.school_class.name}?`,
            )
        ) {
            router.delete(route('class-subjects.destroy', assignment.id), {
                preserveScroll: true,
            });
        }
    };

    const teacherName = (assignment: Assignment) =>
        assignment.teacher
            ? `${assignment.teacher.first_name} ${assignment.teacher.last_name}`
            : null;

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Class Subjects
                </h2>
            }
        >
            <Head title="Class Subjects" />

            <div className="py-12">
                <div className="mx-auto max-w-5xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    {/* Assign form */}
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 className="mb-4 text-lg font-semibold text-gray-900">
                            Assign Subject to Class
                        </h3>
                        <form onSubmit={submit} className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                            <div>
                                <InputLabel htmlFor="assign-class" value="Class" />
                                <select
                                    id="assign-class"
                                    value={data.school_class_id}
                                    onChange={(e) => setData('school_class_id', e.target.value)}
                                    className={selectClass}
                                >
                                    <option value="">Select class…</option>
                                    {classes.map((schoolClass) => (
                                        <option key={schoolClass.id} value={schoolClass.id}>
                                            {schoolClass.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.school_class_id} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="assign-subject" value="Subject" />
                                <select
                                    id="assign-subject"
                                    value={data.subject_id}
                                    onChange={(e) => setData('subject_id', e.target.value)}
                                    className={selectClass}
                                >
                                    <option value="">Select subject…</option>
                                    {subjects.map((subject) => (
                                        <option key={subject.id} value={subject.id}>
                                            {subject.code ? `${subject.code} — ` : ''}
                                            {subject.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.subject_id} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="assign-teacher" value="Teacher (optional)" />
                                <select
                                    id="assign-teacher"
                                    value={data.teacher_id}
                                    onChange={(e) => setData('teacher_id', e.target.value)}
                                    className={selectClass}
                                >
                                    <option value="">Unassigned</option>
                                    {teachers.map((teacher) => (
                                        <option key={teacher.id} value={teacher.id}>
                                            {teacher.first_name} {teacher.last_name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.teacher_id} className="mt-1" />
                            </div>
                            <div className="flex items-end">
                                <PrimaryButton disabled={processing} className="w-full justify-center">
                                    Assign
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    {/* Filter by class */}
                    <div className="mt-6 flex items-center justify-between gap-3">
                        <h3 className="text-sm font-semibold uppercase tracking-wide text-gray-500">
                            {assignments.length} assignment{assignments.length === 1 ? '' : 's'}
                        </h3>
                        <select
                            value={filters.school_class_id ?? ''}
                            onChange={(e) => {
                                const value = e.target.value;
                                router.get(
                                    route('class-subjects.index'),
                                    value ? { school_class_id: value } : {},
                                    { preserveState: true, preserveScroll: true },
                                );
                            }}
                            className="w-56 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All classes</option>
                            {classes.map((schoolClass) => (
                                <option key={schoolClass.id} value={schoolClass.id}>
                                    {schoolClass.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    {/* Assignments list */}
                    <div className="mt-4 overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        {assignments.length === 0 ? (
                            <p className="p-6 text-sm text-gray-500">
                                No assignments yet. Use the form above to assign a subject to a
                                class.
                            </p>
                        ) : (
                            <ul className="divide-y divide-gray-100">
                                {assignments.map((assignment) => (
                                    <li
                                        key={assignment.id}
                                        className="flex flex-wrap items-center justify-between gap-3 px-6 py-4"
                                    >
                                        <div className="flex items-center gap-4">
                                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-sm font-bold text-indigo-600">
                                                {assignment.subject.code
                                                    ? assignment.subject.code.slice(0, 2)
                                                    : assignment.subject.name.slice(0, 2)}
                                            </div>
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <span className="text-sm font-semibold text-gray-900">
                                                        {assignment.subject.name}
                                                    </span>
                                                    <span className="text-xs text-gray-400">
                                                        {assignment.school_class.name}
                                                    </span>
                                                </div>
                                                <p className="mt-0.5 text-xs text-gray-500">
                                                    {teacherName(assignment) ??
                                                        'No teacher assigned yet'}
                                                </p>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => remove(assignment)}
                                            className="text-sm font-medium text-red-600 hover:text-red-500"
                                        >
                                            Remove
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
