import InputLabel from '@/Components/InputLabel';
import {
    RecordsPageHeader,
    RecordsToolbar,
    SchoolDataTable,
    StatusBadge,
    TableEmptyState,
} from '@/Components/SchoolDataTable';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PaginatedData, Student } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';

interface IndexProps {
    students: PaginatedData<Student>;
    filters: { search: string; status: string };
}

const statusTone = {
    active: 'success',
    graduated: 'info',
    transferred: 'warning',
    withdrawn: 'neutral',
} as const;

function studentName(student: Student): string {
    return (
        student.full_name ?? `${student.first_name} ${student.last_name}`
    );
}

export default function Index({ students, filters }: IndexProps) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        status: filters.status ?? '',
    });
    const hasFilters = Boolean(filters.search || filters.status);

    const applyFilters = (event?: React.FormEvent) => {
        event?.preventDefault();
        get(route('students.index'), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const updateStatus = (status: string) => {
        setData('status', status);
        router.get(
            route('students.index'),
            { ...data, status },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const clearFilters = () => {
        setData({ search: '', status: '' });
        router.get(
            route('students.index'),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const destroy = (student: Student) => {
        if (confirm(`Delete student ${studentName(student)}?`)) {
            router.delete(route('students.destroy', student.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <RecordsPageHeader
                    eyebrow="People · Student information"
                    title="Students"
                    description="Find enrollment identities, guardians, and current standing from one authoritative student register."
                    actions={
                        <Link
                            href={route('students.create')}
                            className="records-primary-action"
                        >
                            <span aria-hidden="true">+</span>
                            Add student
                        </Link>
                    }
                />
            }
        >
            <Head title="Students" />

            <div className="records-page mx-auto max-w-7xl">
                <form onSubmit={applyFilters}>
                    <RecordsToolbar
                        actions={
                            <>
                                {hasFilters && (
                                    <button
                                        type="button"
                                        onClick={clearFilters}
                                        className="records-secondary-action"
                                    >
                                        Clear
                                    </button>
                                )}
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="records-primary-action"
                                >
                                    {processing ? 'Searching…' : 'Search records'}
                                </button>
                            </>
                        }
                    >
                        <div className="records-filter-field" data-grow="true">
                            <InputLabel htmlFor="search" value="Search" />
                            <TextInput
                                id="search"
                                type="search"
                                value={data.search}
                                onChange={(event) =>
                                    setData('search', event.target.value)
                                }
                                className="mt-1 w-full"
                                placeholder="Name or student number…"
                            />
                        </div>
                        <div className="records-filter-field">
                            <InputLabel htmlFor="status" value="Status" />
                            <Select
                                id="status"
                                value={data.status}
                                onChange={(event) =>
                                    updateStatus(event.target.value)
                                }
                                className="mt-1 w-full"
                            >
                                <option value="">All statuses</option>
                                <option value="active">Active</option>
                                <option value="graduated">Graduated</option>
                                <option value="transferred">Transferred</option>
                                <option value="withdrawn">Withdrawn</option>
                            </Select>
                        </div>
                    </RecordsToolbar>
                </form>

                <SchoolDataTable
                    caption="Student records"
                    recordLabel={students.total === 1 ? 'student record' : 'student records'}
                    total={students.total}
                    pagination={students.links}
                    minWidthClassName="min-w-[52rem]"
                >
                    <thead>
                        <tr>
                            <th scope="col">Student no.</th>
                            <th scope="col">Student</th>
                            <th scope="col">Gender</th>
                            <th scope="col">Guardian</th>
                            <th scope="col">Status</th>
                            <th scope="col" className="text-end">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {students.data.map((student) => (
                            <tr key={student.id}>
                                <td className="whitespace-nowrap font-mono text-xs tabular-nums text-white/70">
                                    {student.student_number}
                                </td>
                                <td className="whitespace-nowrap">
                                    <p className="school-table-primary">
                                        {studentName(student)}
                                    </p>
                                </td>
                                <td className="whitespace-nowrap capitalize">
                                    {student.gender ?? '—'}
                                </td>
                                <td className="whitespace-nowrap">
                                    {student.guardian?.full_name ?? 'Not assigned'}
                                </td>
                                <td className="whitespace-nowrap">
                                    <StatusBadge tone={statusTone[student.status]}>
                                        {student.status}
                                    </StatusBadge>
                                </td>
                                <td className="whitespace-nowrap text-end">
                                    <span className="school-table-actions">
                                        <Link
                                            href={route('students.edit', student.id)}
                                            className="school-table-action"
                                            aria-label={`Edit ${studentName(student)}`}
                                        >
                                            Edit
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() => destroy(student)}
                                            className="school-table-action"
                                            data-tone="danger"
                                            aria-label={`Delete ${studentName(student)}`}
                                        >
                                            Delete
                                        </button>
                                    </span>
                                </td>
                            </tr>
                        ))}
                        {students.data.length === 0 && (
                            <TableEmptyState
                                colSpan={6}
                                title={
                                    hasFilters
                                        ? 'No students match these filters'
                                        : 'No students have been added'
                                }
                                description={
                                    hasFilters
                                        ? 'Clear or adjust the filters to return to the full student register.'
                                        : 'Add the first student to begin enrollment, attendance, and academic records.'
                                }
                                action={
                                    hasFilters ? (
                                        <button
                                            type="button"
                                            onClick={clearFilters}
                                            className="records-secondary-action"
                                        >
                                            Clear filters
                                        </button>
                                    ) : (
                                        <Link
                                            href={route('students.create')}
                                            className="records-primary-action"
                                        >
                                            Add student
                                        </Link>
                                    )
                                }
                            />
                        )}
                    </tbody>
                </SchoolDataTable>
            </div>
        </AuthenticatedLayout>
    );
}
