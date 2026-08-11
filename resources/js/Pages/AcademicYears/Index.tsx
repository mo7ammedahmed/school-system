import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

interface SemesterData {
    id: number;
    name: string;
    starts_at?: string | null;
    ends_at?: string | null;
    is_active: boolean;
}

interface AcademicYearData {
    id: number;
    name: string;
    start_date?: string | null;
    end_date?: string | null;
    is_current: boolean;
    allows_overlap: boolean;
    semesters: SemesterData[];
}

interface IndexProps {
    years: AcademicYearData[];
}

const fieldClass =
    'mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

function SemesterForm({ yearId }: { yearId: number }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        academic_year_id: yearId,
        name: '',
        starts_at: '',
        ends_at: '',
        is_active: false,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('academics.semesters.store'), {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    if (!open) {
        return (
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="mt-3 text-sm font-medium text-indigo-600 hover:text-indigo-500"
            >
                + Add Semester
            </button>
        );
    }

    return (
        <form onSubmit={submit} className="mt-3 rounded-lg bg-gray-50 p-4">
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel htmlFor={`sem-name-${yearId}`} value="Semester Name" />
                    <TextInput
                        id={`sem-name-${yearId}`}
                        type="text"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        className={fieldClass}
                        placeholder="First Semester"
                    />
                    <InputError message={errors.name} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor={`sem-start-${yearId}`} value="Starts" />
                    <TextInput
                        id={`sem-start-${yearId}`}
                        type="date"
                        value={data.starts_at}
                        onChange={(e) => setData('starts_at', e.target.value)}
                        className={fieldClass}
                    />
                    <InputError message={errors.starts_at} className="mt-1" />
                </div>
                <div>
                    <InputLabel htmlFor={`sem-end-${yearId}`} value="Ends" />
                    <TextInput
                        id={`sem-end-${yearId}`}
                        type="date"
                        value={data.ends_at}
                        onChange={(e) => setData('ends_at', e.target.value)}
                        className={fieldClass}
                    />
                    <InputError message={errors.ends_at} className="mt-1" />
                </div>
            </div>
            <label className="mt-3 flex items-center gap-2 text-sm text-gray-700">
                <input
                    type="checkbox"
                    checked={data.is_active}
                    onChange={(e) => setData('is_active', e.target.checked)}
                    className="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                />
                Make this the active semester
            </label>
            <div className="mt-4 flex items-center gap-3">
                <PrimaryButton disabled={processing}>Add Semester</PrimaryButton>
                <button
                    type="button"
                    onClick={() => {
                        reset();
                        setOpen(false);
                    }}
                    className="text-sm text-gray-600 hover:text-gray-900"
                >
                    Cancel
                </button>
            </div>
        </form>
    );
}

export default function Index({ years }: IndexProps) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        start_date: '',
        end_date: '',
        term_structure: '',
        allows_overlap: false,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('academics.years.store'), {
            onSuccess: () => {
                setData({ name: '', start_date: '', end_date: '', term_structure: '', allows_overlap: false });
            },
        });
    };

    const setCurrent = (year: AcademicYearData) => {
        router.put(
            route('academics.years.update', year.id),
            {
                name: year.name,
                start_date: year.start_date ?? '',
                end_date: year.end_date ?? '',
                is_current: true,
            },
            { preserveScroll: true },
        );
    };

    const deleteYear = (year: AcademicYearData) => {
        if (confirm(`Delete academic year "${year.name}"?`)) {
            router.delete(route('academics.years.destroy', year.id), {
                preserveScroll: true,
            });
        }
    };

    const activateSemester = (semester: SemesterData) => {
        router.put(
            route('academics.semesters.update', semester.id),
            {
                name: semester.name,
                starts_at: semester.starts_at ?? '',
                ends_at: semester.ends_at ?? '',
                is_active: true,
            },
            { preserveScroll: true },
        );
    };

    const deleteSemester = (semester: SemesterData) => {
        if (confirm(`Delete semester "${semester.name}"?`)) {
            router.delete(route('academics.semesters.destroy', semester.id), {
                preserveScroll: true,
            });
        }
    };

    const fmtDate = (value?: string | null) => {
        if (!value) return '—';
        const [y, m, d] = value.slice(0, 10).split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-GB', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Academics
                </h2>
            }
        >
            <Head title="Academics" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    {/* Add academic year */}
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 className="mb-4 text-lg font-semibold text-gray-900">
                            Add Academic Year
                        </h3>
                        <form onSubmit={submit} className="grid grid-cols-1 gap-4 sm:grid-cols-4">
                            <div className="sm:col-span-2">
                                <InputLabel htmlFor="year-name" value="Year Name" />
                                <TextInput
                                    id="year-name"
                                    type="text"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    className={fieldClass}
                                    placeholder="2026/2027"
                                />
                                <InputError message={errors.name} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="year-start" value="Starts" />
                                <TextInput
                                    id="year-start"
                                    type="date"
                                    value={data.start_date}
                                    onChange={(e) => setData('start_date', e.target.value)}
                                    className={fieldClass}
                                />
                                <InputError message={errors.start_date} className="mt-1" />
                            </div>
                            <div>
                                <InputLabel htmlFor="year-end" value="Ends" />
                                <TextInput
                                    id="year-end"
                                    type="date"
                                    value={data.end_date}
                                    onChange={(e) => setData('end_date', e.target.value)}
                                    className={fieldClass}
                                />
                                <InputError message={errors.end_date} className="mt-1" />
                            </div>
                            <div className="sm:col-span-2">
                                <InputLabel htmlFor="term-structure" value="Term Structure" />
                                <select
                                    id="term-structure"
                                    value={data.term_structure}
                                    onChange={(e) => setData('term_structure', e.target.value)}
                                    className={fieldClass}
                                >
                                    <option value="">No preset — add terms manually</option>
                                    <option value="semesters">2 Semesters</option>
                                    <option value="trimesters">3 Trimesters</option>
                                    <option value="quarters">4 Quarters</option>
                                </select>
                                <InputError message={errors.term_structure} className="mt-1" />
                            </div>
                            <div className="sm:col-span-2 flex items-end pb-1">
                                <label className="flex items-center gap-2 text-sm text-gray-700">
                                    <input
                                        type="checkbox"
                                        checked={data.allows_overlap}
                                        onChange={(e) => setData('allows_overlap', e.target.checked)}
                                        className="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    Allow overlapping years (university-style calendars)
                                </label>
                            </div>

                            <div className="sm:col-span-4 flex justify-end">
                                <PrimaryButton disabled={processing}>
                                    Create Year
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    {/* Years + semesters */}
                    <div className="mt-6 space-y-4">
                        {years.map((year) => (
                            <div
                                key={year.id}
                                className="overflow-hidden bg-white shadow-sm sm:rounded-lg"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4">
                                    <div>
                                        <div className="flex items-center gap-3">
                                            <h3 className="text-base font-semibold text-gray-900">
                                                {year.name}
                                            </h3>
                                            {year.is_current && (
                                                <span className="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">
                                                    Current
                                                </span>
                                            )}
                                            {year.allows_overlap && (
                                                <span className="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">
                                                    Overlap allowed
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-0.5 text-xs text-gray-500">
                                            {fmtDate(year.start_date)} → {fmtDate(year.end_date)}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        {!year.is_current && (
                                            <button
                                                type="button"
                                                onClick={() => setCurrent(year)}
                                                className="text-sm font-medium text-indigo-600 hover:text-indigo-500"
                                            >
                                                Make Current
                                            </button>
                                        )}
                                        <button
                                            type="button"
                                            onClick={() => deleteYear(year)}
                                            className="text-sm font-medium text-red-600 hover:text-red-500"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>

                                <div className="px-6 py-4">
                                    {year.semesters.length === 0 ? (
                                        <p className="text-sm text-gray-500">
                                            No semesters yet.
                                        </p>
                                    ) : (
                                        <ul className="divide-y divide-gray-100">
                                            {year.semesters.map((semester) => (
                                                <li
                                                    key={semester.id}
                                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                                >
                                                    <div>
                                                        <div className="flex items-center gap-2">
                                                            <span className="text-sm font-medium text-gray-900">
                                                                {semester.name}
                                                            </span>
                                                            {semester.is_active && (
                                                                <span className="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">
                                                                    Active
                                                                </span>
                                                            )}
                                                        </div>
                                                        <p className="mt-0.5 text-xs text-gray-500">
                                                            {fmtDate(semester.starts_at)} →{' '}
                                                            {fmtDate(semester.ends_at)}
                                                        </p>
                                                    </div>
                                                    <div className="flex items-center gap-3">
                                                        {!semester.is_active && (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    activateSemester(semester)
                                                                }
                                                                className="text-sm font-medium text-indigo-600 hover:text-indigo-500"
                                                            >
                                                                Set Active
                                                            </button>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => deleteSemester(semester)}
                                                            className="text-sm font-medium text-red-600 hover:text-red-500"
                                                        >
                                                            Delete
                                                        </button>
                                                    </div>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                    <SemesterForm yearId={year.id} />
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
