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
import { PaginatedData, Teacher } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';

interface IndexProps {
    teachers: PaginatedData<Teacher>;
    filters: { search: string; specialization: string };
    specializations: string[];
}

function teacherName(teacher: Teacher): string {
    return (
        teacher.full_name ?? `${teacher.first_name} ${teacher.last_name}`
    );
}

function formatDate(date?: string | null): string {
    if (!date) return 'Not recorded';

    return new Intl.DateTimeFormat(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${date}T00:00:00`));
}

export default function Index({
    teachers,
    filters,
    specializations,
}: IndexProps) {
    const { data, setData, get, processing } = useForm({
        search: filters.search ?? '',
        specialization: filters.specialization ?? '',
    });
    const hasFilters = Boolean(filters.search || filters.specialization);

    const applyFilters = (event?: React.FormEvent) => {
        event?.preventDefault();
        get(route('teachers.index'), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const updateSpecialization = (specialization: string) => {
        setData('specialization', specialization);
        router.get(
            route('teachers.index'),
            { ...data, specialization },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const clearFilters = () => {
        setData({ search: '', specialization: '' });
        router.get(
            route('teachers.index'),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const destroy = (teacher: Teacher) => {
        if (confirm(`Delete teacher ${teacherName(teacher)}?`)) {
            router.delete(route('teachers.destroy', teacher.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <RecordsPageHeader
                    eyebrow="People · Faculty directory"
                    title="Teachers"
                    description="Maintain faculty identities, subject expertise, contact details, and employment dates."
                    actions={
                        <Link
                            href={route('teachers.create')}
                            className="records-primary-action"
                        >
                            <span aria-hidden="true">+</span>
                            Add teacher
                        </Link>
                    }
                />
            }
        >
            <Head title="Teachers" />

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
                                placeholder="Name or employee number…"
                            />
                        </div>
                        <div className="records-filter-field">
                            <InputLabel
                                htmlFor="specialization"
                                value="Specialization"
                            />
                            <Select
                                id="specialization"
                                value={data.specialization}
                                onChange={(event) =>
                                    updateSpecialization(event.target.value)
                                }
                                className="mt-1 w-full"
                            >
                                <option value="">All specializations</option>
                                {specializations.map((specialization) => (
                                    <option
                                        key={specialization}
                                        value={specialization}
                                    >
                                        {specialization}
                                    </option>
                                ))}
                            </Select>
                        </div>
                    </RecordsToolbar>
                </form>

                <SchoolDataTable
                    caption="Teacher records"
                    recordLabel={teachers.total === 1 ? 'teacher record' : 'teacher records'}
                    total={teachers.total}
                    pagination={teachers.links}
                    minWidthClassName="min-w-[56rem]"
                >
                    <thead>
                        <tr>
                            <th scope="col">Employee no.</th>
                            <th scope="col">Teacher</th>
                            <th scope="col">Specialization</th>
                            <th scope="col">Email</th>
                            <th scope="col">Hire date</th>
                            <th scope="col" className="text-end">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {teachers.data.map((teacher) => (
                            <tr key={teacher.id}>
                                <td className="whitespace-nowrap font-mono text-xs tabular-nums text-white/70">
                                    {teacher.employee_number}
                                </td>
                                <td className="whitespace-nowrap">
                                    <p className="school-table-primary">
                                        {teacherName(teacher)}
                                    </p>
                                </td>
                                <td className="whitespace-nowrap">
                                    {teacher.specialization ? (
                                        <StatusBadge tone="info">
                                            {teacher.specialization}
                                        </StatusBadge>
                                    ) : (
                                        'Not assigned'
                                    )}
                                </td>
                                <td className="whitespace-nowrap">
                                    {teacher.email ? (
                                        <a
                                            href={`mailto:${teacher.email}`}
                                            className="text-white/70 hover:text-[var(--app-accent)]"
                                        >
                                            {teacher.email}
                                        </a>
                                    ) : (
                                        'Not recorded'
                                    )}
                                </td>
                                <td className="whitespace-nowrap">
                                    {formatDate(teacher.hire_date)}
                                </td>
                                <td className="whitespace-nowrap text-end">
                                    <span className="school-table-actions">
                                        <Link
                                            href={route('teachers.edit', teacher.id)}
                                            className="school-table-action"
                                            aria-label={`Edit ${teacherName(teacher)}`}
                                        >
                                            Edit
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() => destroy(teacher)}
                                            className="school-table-action"
                                            data-tone="danger"
                                            aria-label={`Delete ${teacherName(teacher)}`}
                                        >
                                            Delete
                                        </button>
                                    </span>
                                </td>
                            </tr>
                        ))}
                        {teachers.data.length === 0 && (
                            <TableEmptyState
                                colSpan={6}
                                title={
                                    hasFilters
                                        ? 'No teachers match these filters'
                                        : 'No teachers have been added'
                                }
                                description={
                                    hasFilters
                                        ? 'Clear or adjust the filters to return to the full faculty directory.'
                                        : 'Add the first teacher to begin class, subject, and timetable assignments.'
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
                                            href={route('teachers.create')}
                                            className="records-primary-action"
                                        >
                                            Add teacher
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
