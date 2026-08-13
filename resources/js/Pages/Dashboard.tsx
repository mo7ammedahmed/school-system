import DataCard, { DataCardTone } from '@/Components/ui/DataCard';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

interface Bar {
    label: string;
    value: number;
}

interface Stat {
    label: string;
    value: string | number;
    tone: string;
}

interface ChildCard {
    student_name: string;
    student_number: string;
    class_name: string;
    attendance_rate: number;
    present: number;
    absent: number;
    average_percent: number | null;
    outstanding_amount: number;
    quizzes_available: number;
    upcoming_exams: UpcomingExam[];
}

interface TodayClass {
    subject_name: string;
    class_name: string;
    period: number | null;
    room: string | null;
}

interface UpcomingExam {
    id: number;
    title: string;
    subject_name: string;
    exam_date: string | null;
    start_time: string | null;
    room: string | null;
}

interface AnnouncementItem {
    id: number;
    title: string;
    body: string;
    audience: string;
    published_at: string | null;
    author: string | null;
}

interface AcademicYearItem {
    id: number;
    name: string;
    start_date: string | null;
    end_date: string | null;
    is_current: boolean;
}

interface AcademicSemesterItem {
    id: number;
    name: string;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
    year_name: string;
}

interface AcademicSnapshot {
    current_year: Omit<AcademicYearItem, 'is_current'> | null;
    active_semester: Omit<AcademicSemesterItem, 'is_active' | 'year_name'> | null;
    years: AcademicYearItem[];
    semesters: AcademicSemesterItem[];
}

interface PdplState {
    collection_enabled: boolean;
    students: number;
    guardians: number;
    total: number;
}

interface AuditEventItem {
    user_name: string;
    event: string;
    description: string;
    created_at: string | null;
}

interface WebhookStatus {
    ok: number;
    failed: number;
    recent: Array<{
        provider: string;
        status: string;
        invoice_number: string | null;
        created_at: string | null;
    }>;
}

interface DashboardProps {
    role: string;
    semester_name?: string | null;
    announcements: AnnouncementItem[];
    hijri_today?: string | null;
    pdpl?: PdplState;
    stats: Stat[];
    academic?: AcademicSnapshot;
    today_classes?: TodayClass[];
    bars?: {
        invoice_statuses?: Bar[];
        class_sizes?: Bar[];
        subject_averages?: Bar[];
        attendance_today?: Bar[];
    };
    cards?: ChildCard[];
    finance?: { overdue: string; overdue_amount: number };
    audit_events?: AuditEventItem[];
    webhooks?: WebhookStatus;
}

const statTone: Record<string, DataCardTone> = {
    emerald: 'ok',
    amber: 'warn',
    rose: 'danger',
    indigo: 'accent',
    sky: 'accent',
    teal: 'accent',
};

const roleLabel: Record<string, string> = {
    admin: 'Administrator',
    accountant: 'Accountant',
    teacher: 'Teacher',
    student: 'Student',
    parent: 'Parent',
};

function fmtDate(value?: string | null) {
    if (!value) return '—';
    const [y, m, d] = value.slice(0, 10).split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function AcademicCalendarCard({ academic }: { academic: AcademicSnapshot }) {
    const makeYearCurrent = (year: AcademicYearItem) => {
        if (year.is_current) return;
        router.put(
            route('academics.years.update', year.id),
            {
                name: year.name,
                start_date: year.start_date ?? '',
                end_date: year.end_date ?? '',
                is_current: true,
                from: 'dashboard',
            },
            { preserveScroll: true },
        );
    };

    const makeSemesterActive = (semester: AcademicSemesterItem) => {
        if (semester.is_active) return;
        router.put(
            route('academics.semesters.update', semester.id),
            {
                name: semester.name,
                starts_at: semester.starts_at ?? '',
                ends_at: semester.ends_at ?? '',
                is_active: true,
                from: 'dashboard',
            },
            { preserveScroll: true },
        );
    };

    const selectClass =
        'w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-white/80 ' +
        'focus:border-[var(--app-accent)] focus:ring-2 focus:ring-[var(--app-accent-soft)] [&>option]:bg-slate-900';

    return (
        <section className="liquid-glass rounded-[1.25rem] p-6">
            <div className="flex items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <span className="h-2 w-2 rounded-full bg-[var(--app-accent)]" />
                    <h2 className="text-sm font-semibold uppercase tracking-[0.14em] text-white/60">
                        Academic calendar
                    </h2>
                </div>
                <Link
                    href={route('academics.index')}
                    className="text-xs font-medium text-[var(--app-accent)] hover:text-[var(--app-accent-hover)]"
                >
                    Manage →
                </Link>
            </div>

            <div className="mt-5 grid gap-4 md:grid-cols-2">
                {/* Current year */}
                <div className="rounded-xl border border-white/8 bg-white/3 p-4">
                    <label
                        htmlFor="dashboard-academic-year"
                        className="block text-[11px] font-medium uppercase tracking-[0.14em] text-white/40"
                    >
                        Academic year
                    </label>
                    {academic.current_year ? (
                        <>
                            <p className="mt-1.5 text-base font-semibold text-white">
                                {academic.current_year.name}
                                <span className="ms-2 rounded-full bg-[var(--app-accent-soft)] px-2 py-0.5 text-[11px] font-medium text-[var(--app-accent-hover)]">
                                    Current
                                </span>
                            </p>
                            <p className="mt-0.5 text-xs text-white/40">
                                {fmtDate(academic.current_year.start_date)} →{' '}
                                {fmtDate(academic.current_year.end_date)}
                            </p>
                        </>
                    ) : (
                        <p className="mt-1.5 text-sm text-white/50">
                            No year set yet — add one in Academics.
                        </p>
                    )}
                    {academic.years.length > 1 && (
                        <select
                            id="dashboard-academic-year"
                            name="academic_year"
                            autoComplete="off"
                            value={academic.current_year?.id ?? ''}
                            onChange={(e) => {
                                const year = academic.years.find(
                                    (y) => String(y.id) === e.target.value,
                                );
                                if (year) makeYearCurrent(year);
                            }}
                            className={`mt-3 ${selectClass}`}
                        >
                            <option value="" disabled>
                                Switch year…
                            </option>
                            {academic.years.map((year) => (
                                <option key={year.id} value={year.id} disabled={year.is_current}>
                                    {year.name}
                                    {year.is_current ? ' (current)' : ''}
                                </option>
                            ))}
                        </select>
                    )}
                </div>

                {/* Active semester */}
                <div className="rounded-xl border border-white/8 bg-white/3 p-4">
                    <label
                        htmlFor="dashboard-semester"
                        className="block text-[11px] font-medium uppercase tracking-[0.14em] text-white/40"
                    >
                        Semester
                    </label>
                    {academic.active_semester ? (
                        <>
                            <p className="mt-1.5 text-base font-semibold text-white">
                                {academic.active_semester.name}
                                <span className="ms-2 rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-medium text-[var(--app-success)]">
                                    Active
                                </span>
                            </p>
                            <p className="mt-0.5 text-xs text-white/40">
                                {fmtDate(academic.active_semester.starts_at)} →{' '}
                                {fmtDate(academic.active_semester.ends_at)}
                            </p>
                        </>
                    ) : (
                        <p className="mt-1.5 text-sm text-white/50">
                            No active semester yet — set one below.
                        </p>
                    )}
                    {academic.semesters.length > 1 && (
                        <select
                            id="dashboard-semester"
                            name="semester"
                            autoComplete="off"
                            value={academic.active_semester?.id ?? ''}
                            onChange={(e) => {
                                const semester = academic.semesters.find(
                                    (s) => String(s.id) === e.target.value,
                                );
                                if (semester) makeSemesterActive(semester);
                            }}
                            className={`mt-3 ${selectClass}`}
                        >
                            <option value="" disabled>
                                Switch semester…
                            </option>
                            {academic.semesters.map((semester) => (
                                <option
                                    key={semester.id}
                                    value={semester.id}
                                    disabled={semester.is_active}
                                >
                                    {semester.name} — {semester.year_name}
                                    {semester.is_active ? ' (active)' : ''}
                                </option>
                            ))}
                        </select>
                    )}
                </div>
            </div>
        </section>
    );
}

function BarChart({ title, items }: { title: string; items: Bar[] }) {
    if (items.length === 0) {
        return null;
    }

    const max = Math.max(1, ...items.map((i) => i.value));

    return (
        <div className="liquid-glass rounded-[1.25rem] p-6">
            <h2 className="text-base font-semibold text-white/90">{title}</h2>
            <div className="mt-4 space-y-3">
                {/* Labels are not guaranteed unique across sources (a teacher's
                    subject averages can repeat a subject per class), so key by
                    position to avoid duplicate-key warnings. */}
                {items.map((item, i) => (
                    <div key={i}>
                        <div className="flex items-center justify-between text-xs text-white/60">
                            <span className="font-medium">{item.label}</span>
                            <span className="tabular-nums">{item.value}</span>
                        </div>
                        <div className="mt-1 h-2 overflow-hidden rounded-full bg-white/8">
                            <div
                                aria-hidden="true"
                                className="h-full rounded-full"
                                style={{
                                    width: `${Math.max((item.value / max) * 100, item.value > 0 ? 4 : 0)}%`,
                                    background: 'var(--app-accent)',
                                }}
                            />
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

function PdplBanner({ pdpl }: { pdpl: PdplState }) {
    const tone = pdpl.collection_enabled
        ? 'border-amber-400/30 bg-amber-400/10 text-amber-200'
        : pdpl.total > 0
          ? 'border-rose-400/30 bg-rose-400/10 text-rose-200'
          : 'border-emerald-400/30 bg-emerald-400/10 text-emerald-200';

    return (
        <Link
            href={route('privacy.edit')}
            className={`flex items-center justify-between gap-4 rounded-[1.25rem] border px-5 py-4 text-sm transition hover:brightness-110 ${tone}`}
        >
            <div className="flex items-center gap-3">
                <svg className="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" strokeWidth={1.7} stroke="currentColor" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                <span>
                    {pdpl.total > 0 ? (
                        <>
                            <span className="font-semibold">
                                {pdpl.total} national ID{pdpl.total === 1 ? '' : 's'} stored
                            </span>{' '}
                            ({pdpl.students} student{pdpl.students === 1 ? '' : 's'},{' '}
                            {pdpl.guardians} guardian{pdpl.guardians === 1 ? '' : 's'}) —
                            {pdpl.collection_enabled
                                ? ' collection is on. Review the PDPL settings.'
                                : ' collection is off, but stored data remains. Review the PDPL settings.'}
                        </>
                    ) : (
                        'No national IDs stored — PDPL collection can be managed in Privacy settings.'
                    )}
                </span>
            </div>
            <span className="shrink-0 text-xs font-semibold uppercase tracking-widest opacity-70">
                Manage →
            </span>
        </Link>
    );
}

const adminOperations = [
    {
        label: 'Take attendance',
        description: 'Open today’s class registers',
        routeName: 'attendance.index',
        path: 'M6.75 3v2.25M17.25 3v2.25M3.75 9h16.5m-15 12h13.5a1.5 1.5 0 001.5-1.5V6.75a1.5 1.5 0 00-1.5-1.5H5.25a1.5 1.5 0 00-1.5 1.5V19.5a1.5 1.5 0 001.5 1.5z',
    },
    {
        label: 'Open gradebook',
        description: 'Record and review assessment results',
        routeName: 'grades.index',
        path: 'M4.5 5.25A2.25 2.25 0 016.75 3h10.5a2.25 2.25 0 012.25 2.25v13.5A2.25 2.25 0 0117.25 21H6.75a2.25 2.25 0 01-2.25-2.25V5.25zm4.5 3h6m-6 3.75h6m-6 3.75h3.75',
    },
    {
        label: 'Manage students',
        description: 'Search the student information register',
        routeName: 'students.index',
        path: 'M15.75 6.75a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0',
    },
    {
        label: 'Review invoices',
        description: 'Follow pending and overdue fees',
        routeName: 'invoices.index',
        path: 'M6.75 3.75h10.5a1.5 1.5 0 011.5 1.5v15l-3-1.5-3 1.5-3-1.5-3 1.5v-15a1.5 1.5 0 011.5-1.5zm2.25 5.25h6m-6 3.75h6',
    },
    {
        label: 'Check enrollments',
        description: 'Confirm current class placements',
        routeName: 'enrollments.index',
        path: 'M12 3.75L3.75 8.25 12 12.75l8.25-4.5L12 3.75zm-5.25 6.75v4.125c0 1.657 2.35 3 5.25 3s5.25-1.343 5.25-3V10.5',
    },
    {
        label: 'Plan examinations',
        description: 'Review schedules and result readiness',
        routeName: 'exams.index',
        path: 'M7.5 3.75h9a1.5 1.5 0 011.5 1.5v13.5a1.5 1.5 0 01-1.5 1.5h-9a1.5 1.5 0 01-1.5-1.5V5.25a1.5 1.5 0 011.5-1.5zM9 8.25h6M9 12h6M9 15.75h3',
    },
] as const;

function SchoolOperations() {
    return (
        <section
            aria-labelledby="school-operations-title"
            className="school-operations"
        >
            <div className="school-operations-heading">
                <div>
                    <p className="records-eyebrow">Daily control desk</p>
                    <h2 id="school-operations-title" className="text-2xl text-white">
                        Run the school day
                    </h2>
                </div>
                <p className="max-w-sm text-xs leading-5 text-white/35">
                    Direct access to the records staff update most often.
                </p>
            </div>
            <div className="school-operations-grid">
                {adminOperations.map((operation) => (
                    <Link
                        key={operation.routeName}
                        href={route(operation.routeName)}
                        className="school-operation-link"
                    >
                        <span className="school-operation-icon" aria-hidden="true">
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.5"
                            >
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d={operation.path}
                                />
                            </svg>
                        </span>
                        <span className="min-w-0">
                            <span className="block font-semibold text-white">
                                {operation.label}
                            </span>
                            <span className="mt-0.5 block text-xs text-white/40">
                                {operation.description}
                            </span>
                        </span>
                        <span className="ms-auto text-[var(--app-accent)]" aria-hidden="true">
                            →
                        </span>
                    </Link>
                ))}
            </div>
        </section>
    );
}

const eventTone: Record<string, string> = {
    created: 'var(--app-ok)',
    updated: 'var(--app-accent)',
    paid: 'var(--app-ok)',
    deleted: 'var(--app-danger)',
};

function ActivityPanel({ events }: { events: AuditEventItem[] }) {
    return (
        <section aria-labelledby="activity-panel-title" className="liquid-glass rounded-[1.25rem]">
            <div className="flex items-center justify-between gap-3 border-b border-white/8 px-6 py-4">
                <div className="flex items-center gap-2">
                    <span aria-hidden="true" className="h-2 w-2 rounded-full bg-[var(--app-accent)]" />
                    <h2 id="activity-panel-title" className="text-sm font-semibold uppercase tracking-[0.14em] text-white/60">
                        Recent activity
                    </h2>
                </div>
                <Link
                    href={route('audit-logs.index')}
                    className="text-xs font-medium text-[var(--app-accent)] hover:text-[var(--app-accent-hover)]"
                >
                    View audit log
                </Link>
            </div>
            <ul className="max-h-80 divide-y divide-white/6 overflow-y-auto overscroll-contain">
                {events.map((event, index) => {
                    const color = eventTone[event.event] ?? 'var(--app-fg-soft)';

                    return (
                        <li key={index} className="flex items-start gap-3 px-6 py-3.5">
                            <span
                                aria-hidden="true"
                                className="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                                style={{ backgroundColor: color }}
                            />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm text-white/85">{event.description}</p>
                                <p className="mt-0.5 text-xs text-white/40">
                                    {event.user_name} · {event.created_at ?? '—'}
                                </p>
                            </div>
                            <span
                                className="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest"
                                style={{ backgroundColor: 'color-mix(in srgb, ' + color + ' 14%, transparent)', color }}
                            >
                                {event.event}
                            </span>
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}

function WebhookPanel({ webhooks }: { webhooks: WebhookStatus }) {
    return (
        <section aria-labelledby="webhooks-panel-title" className="liquid-glass rounded-[1.25rem]">
            <div className="flex items-center justify-between gap-3 border-b border-white/8 px-6 py-4">
                <div className="flex items-center gap-2">
                    <span aria-hidden="true" className="h-2 w-2 rounded-full bg-[var(--app-ok)]" />
                    <h2 id="webhooks-panel-title" className="text-sm font-semibold uppercase tracking-[0.14em] text-white/60">
                        Payment webhooks
                    </h2>
                </div>
                <Link
                    href={route('gateway.edit')}
                    className="text-xs font-medium text-[var(--app-accent)] hover:text-[var(--app-accent-hover)]"
                >
                    Gateway status
                </Link>
            </div>

            <div className="grid grid-cols-2 gap-3 border-b border-white/8 px-6 py-4">
                <div className="rounded-xl border border-white/8 bg-white/3 p-3">
                    <p className="text-lg font-bold tabular-nums" style={{ color: 'var(--app-ok)' }}>
                        {webhooks.ok}
                    </p>
                    <p className="mt-0.5 text-[11px] uppercase tracking-widest text-white/45">Delivered</p>
                </div>
                <div className="rounded-xl border border-white/8 bg-white/3 p-3">
                    <p className="text-lg font-bold tabular-nums" style={{ color: 'var(--app-danger)' }}>
                        {webhooks.failed}
                    </p>
                    <p className="mt-0.5 text-[11px] uppercase tracking-widest text-white/45">Failed / flagged</p>
                </div>
            </div>

            <ul className="divide-y divide-white/6">
                {webhooks.recent.length === 0 && (
                    <li className="px-6 py-5 text-sm text-white/45">
                        No gateway deliveries yet — webhooks will appear here once payments flow.
                    </li>
                )}
                {webhooks.recent.map((delivery, index) => (
                    <li key={index} className="flex items-center gap-3 px-6 py-3">
                        <span
                            aria-hidden="true"
                            className={`h-2 w-2 shrink-0 rounded-full ${
                                delivery.status === 'ok' ? 'bg-[var(--app-ok)]' : 'bg-[var(--app-danger)]'
                            }`}
                        />
                        <span className="min-w-0 flex-1">
                            <span className="block truncate text-sm capitalize text-white/85">
                                {delivery.provider}
                                {delivery.invoice_number ? ` · ${delivery.invoice_number}` : ''}
                            </span>
                            <span className="block text-xs text-white/40">{delivery.created_at ?? '—'}</span>
                        </span>
                        <span
                            className="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest"
                            style={{
                                backgroundColor:
                                    'color-mix(in srgb, ' +
                                    (delivery.status === 'ok' ? 'var(--app-ok)' : 'var(--app-danger)') +
                                    ' 14%, transparent)',
                                color:
                                    delivery.status === 'ok' ? 'var(--app-ok)' : 'var(--app-danger)',
                            }}
                        >
                            {delivery.status}
                        </span>
                    </li>
                ))}
            </ul>
        </section>
    );
}

function TodayClassesPanel({ classes }: { classes: TodayClass[] }) {
    return (
        <section
            aria-labelledby="today-classes-title"
            className="liquid-glass rounded-[1.25rem] p-6"
        >
            <div className="flex items-center gap-2">
                <span aria-hidden="true" className="h-2 w-2 rounded-full bg-[var(--app-accent)]" />
                <h2
                    id="today-classes-title"
                    className="text-sm font-semibold uppercase tracking-[0.14em] text-white/60"
                >
                    Today&rsquo;s classes
                </h2>
                <Link
                    href={route('timetable.my')}
                    className="ms-auto text-xs font-medium text-[var(--app-accent)] hover:text-[var(--app-accent-hover)]"
                >
                    Full timetable
                </Link>
            </div>
            {classes.length === 0 ? (
                <p className="mt-4 text-sm text-white/45">
                    No classes scheduled today — enjoy the break.
                </p>
            ) : (
                <ol className="mt-4 grid gap-2 sm:grid-cols-2">
                    {classes.map((entry, index) => (
                        <li
                            key={index}
                            className="flex items-center gap-3 rounded-xl border border-white/8 bg-white/3 px-4 py-3"
                        >
                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/5 text-xs font-bold tabular-nums text-[var(--app-accent)]">
                                {entry.period ? `P${entry.period}` : '—'}
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-sm font-medium text-white/90">
                                    {entry.subject_name}
                                </span>
                                <span className="block text-xs text-white/40">
                                    {entry.class_name}
                                    {entry.room ? ` · ${entry.room}` : ''}
                                </span>
                            </span>
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}

function ChildCardView({ card }: { card: ChildCard }) {
    return (
        <article className="liquid-glass rounded-[1.25rem] p-6">
            <div className="flex items-center justify-between gap-4">
                <div className="min-w-0">
                    <p className="truncate text-base font-semibold text-white">
                        {card.student_name}
                    </p>
                    <p className="truncate text-xs text-white/40">
                        {card.student_number} · {card.class_name}
                    </p>
                </div>
                <div className="shrink-0 text-right">
                    <p className="text-[11px] font-medium uppercase tracking-[0.14em] text-white/40">
                        Average
                    </p>
                    <p
                        className="text-2xl font-semibold"
                        style={{ color: 'var(--app-accent)' }}
                    >
                        {card.average_percent !== null
                            ? `${card.average_percent}%`
                            : '—'}
                    </p>
                </div>
            </div>

            <div className="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <DataCard label="Attendance" value={`${card.attendance_rate}%`} tone="ok" />
                <DataCard
                    label="Outstanding"
                    value={`${card.outstanding_amount.toLocaleString()} SAR`}
                    tone={card.outstanding_amount > 0 ? 'warn' : 'ok'}
                />
                <DataCard label="Quizzes open" value={card.quizzes_available} tone="accent" />
                <DataCard label="Exams upcoming" value={card.upcoming_exams.length} tone="accent" />
            </div>

            {card.upcoming_exams.length > 0 && (
                <div className="mt-5 border-t border-white/8 pt-4">
                    <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/40">
                        Upcoming exams
                    </p>
                    <ul className="mt-2 divide-y divide-white/6">
                        {card.upcoming_exams.map((exam) => (
                            <li key={exam.id} className="flex items-center gap-3 py-2">
                                <span className="shrink-0 rounded-md border border-white/10 bg-white/5 px-2 py-1 text-[11px] font-medium tabular-nums text-white/60">
                                    {exam.exam_date ? fmtDate(exam.exam_date) : '—'}
                                </span>
                                <span className="min-w-0 flex-1 truncate text-sm text-white/85">
                                    {exam.subject_name}
                                    <span className="text-white/40"> — {exam.title}</span>
                                </span>
                                <span className="shrink-0 text-xs text-white/40">
                                    {exam.start_time ?? ''}
                                    {exam.room ? ` · ${exam.room}` : ''}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </article>
    );
}

export default function Dashboard({
    role,
    semester_name,
    announcements,
    pdpl,
    hijri_today,
    stats,
    academic,
    today_classes,
    bars,
    cards,
    finance,
    audit_events,
    webhooks,
}: DashboardProps) {
    const { auth } = usePage<PageProps>().props;
    const user = auth.user;
    const now = new Date();

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center gap-2">
                    <h1 className="text-2xl font-semibold text-white">
                        Dashboard
                    </h1>
                    <span className="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-white/70">
                        {roleLabel[role] ?? role}
                    </span>
                    {semester_name && (
                        <span className="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-white/50">
                            {semester_name}
                        </span>
                    )}
                </div>
            }
        >
            <Head title="Dashboard" />

            <div className="mx-auto max-w-7xl space-y-8">
                <div className="flex items-end justify-between gap-4">
                    <div>
                        <time
                            dateTime={now.toISOString().slice(0, 10)}
                            className="text-[11px] font-medium uppercase tracking-[0.18em] text-white/40"
                        >
                            {now.toLocaleDateString(undefined, {
                                weekday: 'long',
                                month: 'long',
                                day: 'numeric',
                            })}
                        </time>
                        {hijri_today && (
                            <p className="mt-1 text-[11px] font-medium tracking-[0.14em] text-white/30">
                                {hijri_today}
                            </p>
                        )}
                        <p className="mt-1 font-[var(--app-font-heading)] text-3xl font-semibold tracking-[-0.02em] text-white sm:text-4xl">
                            Welcome back, {user.name.split(' ')[0]}
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        {/* The public welcome page opens in this same tab — a
                            full load so the visitor sees the live site. */}
                        <a
                            href={route('welcome')}
                            target="_self"
                            className="hidden items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-4 py-1.5 text-xs font-medium text-white/60 transition hover:bg-white/10 hover:text-white sm:flex"
                        >
                            <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" strokeWidth={1.7} stroke="currentColor" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
                            </svg>
                            View public site
                        </a>
                        <Link
                            href={route('dashboard')}
                            className="hidden rounded-full border border-white/10 bg-white/5 px-4 py-1.5 text-xs font-medium text-white/60 transition hover:bg-white/10 hover:text-white sm:block"
                        >
                            Refresh
                        </Link>
                    </div>
                </div>

                {role === 'admin' && pdpl && (
                    <PdplBanner pdpl={pdpl} />
                )}

                {role === 'admin' && academic && (
                    <AcademicCalendarCard academic={academic} />
                )}

                {role === 'admin' && <SchoolOperations />}

                {role === 'admin' && audit_events && webhooks && (
                    <section className="grid gap-4 lg:grid-cols-2">
                        <ActivityPanel events={audit_events} />
                        <WebhookPanel webhooks={webhooks} />
                    </section>
                )}

                {announcements.length > 0 && (
                    <section className="liquid-glass rounded-[1.25rem]">
                        <div className="flex items-center gap-2 border-b border-white/8 px-6 py-4">
                            <span aria-hidden="true" className="h-2 w-2 rounded-full bg-[var(--app-accent)]" />
                            <h2 className="text-sm font-semibold uppercase tracking-[0.14em] text-white/60">
                                Announcements
                            </h2>
                        </div>
                        <div className="divide-y divide-white/6">
                            {announcements.map((announcement) => (
                                <div key={announcement.id} className="px-6 py-4">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <p className="text-[15px] font-medium text-white">
                                            {announcement.title}
                                        </p>
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-[11px] font-medium ${
                                                announcement.audience === 'all'
                                                    ? 'bg-[var(--app-accent-soft)] text-[var(--app-accent-hover)]'
                                                    : 'border border-white/10 bg-white/5 text-white/60'
                                            }`}
                                        >
                                            {announcement.audience}
                                        </span>
                                    </div>
                                    <p className="mt-1 whitespace-pre-wrap text-sm text-white/60">
                                        {announcement.body}
                                    </p>
                                    <p className="mt-1.5 text-xs text-white/35">
                                        {announcement.author ?? '—'} ·{' '}
                                        {announcement.published_at
                                            ? new Date(announcement.published_at).toLocaleString()
                                            : ''}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                {stats.length > 0 && (
                    <section aria-labelledby="operating-snapshot-title">
                        <div className="mb-4 flex items-end justify-between gap-4">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-[0.2em] text-[var(--app-accent)]">
                                    Operating snapshot
                                </p>
                                <h2 id="operating-snapshot-title" className="mt-1 text-2xl text-white">
                                    Today at a glance
                                </h2>
                            </div>
                            <p className="hidden max-w-sm text-end text-xs leading-5 text-white/35 md:block">
                                Enrollment, finance, and academic signals in one view.
                            </p>
                        </div>

                        <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-5">
                            {stats.map((stat) => (
                                <DataCard
                                    key={stat.label}
                                    label={stat.label}
                                    value={stat.value}
                                    tone={statTone[stat.tone] ?? 'accent'}
                                />
                            ))}
                        </div>
                    </section>
                )}

                {role === 'teacher' && today_classes && (
                    <TodayClassesPanel classes={today_classes} />
                )}

                {bars && (
                    <section className="grid gap-4 lg:grid-cols-2">
                        {bars.invoice_statuses && (
                            <BarChart title="Invoices by status" items={bars.invoice_statuses} />
                        )}
                        {bars.class_sizes && (
                            <BarChart title="Students per class" items={bars.class_sizes} />
                        )}
                        {bars.subject_averages && (
                            <BarChart title="Subject averages" items={bars.subject_averages} />
                        )}
                        {bars.attendance_today && (
                            <BarChart title="Attendance today" items={bars.attendance_today} />
                        )}
                    </section>
                )}

                {finance && (
                    <section
                        aria-label="Finance status"
                        className={`flex flex-wrap items-center justify-between gap-4 rounded-[1.25rem] border px-5 py-4 text-sm ${
                            finance.overdue_amount > 0
                                ? 'border-rose-400/25 bg-rose-400/8 text-rose-200'
                                : 'border-emerald-400/20 bg-emerald-400/6 text-emerald-200'
                        }`}
                    >
                        <div className="flex items-center gap-3">
                            <span
                                aria-hidden="true"
                                className={`flex h-9 w-9 items-center justify-center rounded-full border ${
                                    finance.overdue_amount > 0
                                        ? 'border-rose-400/25 bg-rose-400/10'
                                        : 'border-emerald-400/20 bg-emerald-400/8'
                                }`}
                            >
                                {finance.overdue_amount > 0 ? '!' : '✓'}
                            </span>
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-[0.16em] opacity-60">
                                    Finance status
                                </p>
                                <p className="mt-0.5 font-medium">
                                    {finance.overdue_amount > 0 ? (
                                        <>
                                            Overdue invoices total{' '}
                                            <span className="font-semibold tabular-nums">{finance.overdue}</span>
                                        </>
                                    ) : (
                                        'No overdue invoices'
                                    )}
                                </p>
                            </div>
                        </div>
                        {finance.overdue_amount > 0 && (
                            <Link
                                href={route('invoices.index')}
                                className="rounded-full border border-current/20 px-3 py-1.5 text-xs font-semibold hover:bg-white/5"
                            >
                                Review invoices
                            </Link>
                        )}
                    </section>
                )}

                {cards && cards.length > 0 && (
                    <section aria-labelledby="children-title">
                        <div className="mb-4 flex items-end justify-between gap-4">
                            <div>
                                <p className="text-[10px] font-semibold uppercase tracking-[0.2em] text-[var(--app-accent)]">
                                    {role === 'parent' ? 'Linked students' : 'Your academics'}
                                </p>
                                <h2 id="children-title" className="mt-1 text-2xl text-white">
                                    {role === 'parent' ? 'Your children' : 'Your progress'}
                                </h2>
                            </div>
                            {role === 'parent' && cards.length > 1 && (
                                <p className="hidden max-w-sm text-end text-xs leading-5 text-white/35 md:block">
                                    One card per linked student — switch between them by scrolling.
                                </p>
                            )}
                        </div>

                        <div className="grid gap-4 lg:grid-cols-2">
                            {cards.map((card) => (
                                <ChildCardView key={card.student_number} card={card} />
                            ))}
                        </div>
                    </section>
                )}

                {cards && cards.length === 0 && stats.length === 0 && (
                    <div className="liquid-glass rounded-[1.25rem] p-10 text-center">
                        <p className="text-sm text-white/50">
                            No student is linked to your account yet. Contact
                            the school to link one.
                        </p>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
