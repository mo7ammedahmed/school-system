import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';

interface SelectOption {
    id: number;
    name: string;
}

interface IndexProps {
    classes: SelectOption[];
    subjects: SelectOption[];
    semesters: SelectOption[];
    default_semester_id?: number | null;
    can_view_audit: boolean;
}

interface Filters {
    school_class_id: string;
    subject_id: string;
    semester_id: string;
    status: string;
    from: string;
    to: string;
}

const emptyFilters: Filters = {
    school_class_id: '',
    subject_id: '',
    semester_id: '',
    status: '',
    from: '',
    to: '',
};

export default function Index({
    classes,
    subjects,
    semesters,
    default_semester_id,
    can_view_audit,
}: IndexProps) {
    const [filters, setFilters] = useState<Filters>({
        ...emptyFilters,
        semester_id: default_semester_id ? String(default_semester_id) : '',
    });

    const attendanceParams = useMemo(() => {
        const params: Record<string, string> = {};
        if (filters.school_class_id) params.school_class_id = filters.school_class_id;
        if (filters.semester_id) params.semester_id = filters.semester_id;
        if (filters.status) params.status = filters.status;
        if (filters.from) params.from = filters.from;
        if (filters.to) params.to = filters.to;
        return params;
    }, [filters]);

    const gradesParams = useMemo(() => {
        const params: Record<string, string> = {};
        if (filters.school_class_id) params.school_class_id = filters.school_class_id;
        if (filters.subject_id) params.subject_id = filters.subject_id;
        if (filters.semester_id) params.semester_id = filters.semester_id;
        return params;
    }, [filters]);

    // The audit trail export accepts from/to (the class/subject/semester/
    // status filters don't apply to it).
    const auditParams = useMemo(() => {
        const params: Record<string, string> = {};
        if (filters.from) params.from = filters.from;
        if (filters.to) params.to = filters.to;
        return params;
    }, [filters]);

    const set = (key: keyof Filters, value: string) =>
        setFilters((prev) => ({ ...prev, [key]: value }));

    const downloadCards = [
        {
            title: 'Invoice Ledger',
            description:
                'All invoices with totals — the accountant’s classic PDF.',
            href: route('invoices.export'),
            format: 'PDF',
            tone: 'bg-[var(--app-accent-soft)] text-[var(--app-accent-hover)]',
        },
        {
            title: 'Attendance — CSV',
            description:
                'Attendance records for Excel (Arabic-safe, UTF-8 with BOM).',
            href: route('exports.attendance-csv', attendanceParams),
            format: 'CSV',
            tone: 'bg-emerald-50 text-emerald-700',
        },
        {
            title: 'Attendance — PDF',
            description:
                'The same register as a print-ready PDF with per-status totals.',
            href: route('exports.attendance-pdf', attendanceParams),
            format: 'PDF',
            tone: 'bg-[var(--app-accent-soft)] text-[var(--app-accent-hover)]',
        },
        {
            title: 'Grades — CSV',
            description: 'Grade entries for Excel, one row per entry.',
            href: route('exports.grades-csv', gradesParams),
            format: 'CSV',
            tone: 'bg-emerald-50 text-emerald-700',
        },
        {
            title: 'Grades — PDF',
            description:
                'Print-ready grade register with class average.',
            href: route('exports.grades-pdf', gradesParams),
            format: 'PDF',
            tone: 'bg-[var(--app-accent-soft)] text-[var(--app-accent-hover)]',
        },
        ...(can_view_audit
            ? [
                  {
                      title: 'Audit Trail — CSV',
                      description:
                          'Every create / update / paid / delete event, for Excel.',
                      href: route('audit-logs.export', {
                          format: 'csv',
                          ...auditParams,
                      }),
                      format: 'CSV' as const,
                      tone: 'bg-amber-50 text-amber-700',
                  },
                  {
                      title: 'Audit Trail — PDF',
                      description:
                          'The full change log as a print-ready document.',
                      href: route('audit-logs.export', {
                          format: 'pdf',
                          ...auditParams,
                      }),
                      format: 'PDF' as const,
                      tone: 'bg-amber-50 text-amber-700',
                  },
              ]
            : []),
    ];

    const isPdf = (format: string) => format === 'PDF';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Export Center
                </h2>
            }
        >
            <Head title="Export Center" />

            <div className="py-12">
                <div className="mx-auto max-w-5xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-6 rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="text-base font-semibold text-gray-800">
                            Filters
                        </h3>
                        <p className="mt-1 text-sm text-gray-500">
                            Applied to the attendance, grades and audit trail
                            exports below (the audit trail uses the date range
                            only). The invoice ledger has its own filters on
                            the Invoices screen.
                        </p>
                        <div className="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-6">
                            <div>
                                <label htmlFor="school_class_id" className="block text-sm font-medium text-gray-700">
                                    Class
                                </label>
                                <select
                                    id="school_class_id"
                                    value={filters.school_class_id}
                                    onChange={(e) => set('school_class_id', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All classes</option>
                                    {classes.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="subject_id" className="block text-sm font-medium text-gray-700">
                                    Subject
                                </label>
                                <select
                                    id="subject_id"
                                    value={filters.subject_id}
                                    onChange={(e) => set('subject_id', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All subjects</option>
                                    {subjects.map((s) => (
                                        <option key={s.id} value={s.id}>{s.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="semester_id" className="block text-sm font-medium text-gray-700">
                                    Semester
                                </label>
                                <select
                                    id="semester_id"
                                    value={filters.semester_id}
                                    onChange={(e) => set('semester_id', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All semesters</option>
                                    {semesters.map((s) => (
                                        <option key={s.id} value={s.id}>{s.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label htmlFor="status" className="block text-sm font-medium text-gray-700">
                                    Status
                                </label>
                                <select
                                    id="status"
                                    value={filters.status}
                                    onChange={(e) => set('status', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All statuses</option>
                                    <option value="present">Present</option>
                                    <option value="absent">Absent</option>
                                    <option value="late">Late</option>
                                    <option value="excused">Excused</option>
                                </select>
                            </div>
                            <div>
                                <label htmlFor="from" className="block text-sm font-medium text-gray-700">
                                    From
                                </label>
                                <input
                                    id="from"
                                    type="date"
                                    value={filters.from}
                                    onChange={(e) => set('from', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label htmlFor="to" className="block text-sm font-medium text-gray-700">
                                    To
                                </label>
                                <input
                                    id="to"
                                    type="date"
                                    value={filters.to}
                                    onChange={(e) => set('to', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        {downloadCards.map((card) => (
                            <a
                                key={card.title}
                                href={card.href}
                                {...(isPdf(card.format)
                                    ? { target: '_blank', rel: 'noopener noreferrer' }
                                    : {})}
                                className="group flex items-center gap-4 rounded-lg border border-white/10 bg-white p-5 shadow-sm transition hover:border-white/25 hover:shadow-md"
                            >
                                <span className={`inline-flex shrink-0 rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider ${card.tone}`}>
                                    {card.format}
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block text-sm font-semibold text-gray-900 group-hover:text-[var(--app-accent-hover)]">
                                        {card.title}
                                    </span>
                                    <span className="mt-0.5 block text-sm text-gray-500">
                                        {card.description}
                                    </span>
                                </span>
                                <span
                                    className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition ${
                                        isPdf(card.format)
                                            ? 'border-[var(--app-accent)]/50 text-[var(--app-accent-hover)] group-hover:bg-[var(--app-accent)] group-hover:text-black'
                                            : 'border-white/15 text-white/60 group-hover:bg-white/10 group-hover:text-white'
                                    }`}
                                >
                                    {isPdf(card.format) ? 'Open' : 'Download'}
                                    <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={2} stroke="currentColor">
                                        <path
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            d={isPdf(card.format)
                                                ? 'M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25'
                                                : 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3'}
                                        />
                                    </svg>
                                </span>
                            </a>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
