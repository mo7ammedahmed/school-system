import Pagination from '@/Components/Pagination';
import { PaginationLink } from '@/types';
import { ReactNode } from 'react';

type StatusTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

interface RecordsPageHeaderProps {
    eyebrow: string;
    title: string;
    description: string;
    actions?: ReactNode;
}

interface RecordsToolbarProps {
    children: ReactNode;
    actions?: ReactNode;
    label?: string;
}

interface SchoolDataTableProps {
    caption: string;
    recordLabel: string;
    total: number;
    children: ReactNode;
    pagination?: PaginationLink[];
    minWidthClassName?: string;
    hint?: string;
}

interface TableEmptyStateProps {
    colSpan: number;
    title: string;
    description: string;
    action?: ReactNode;
}

interface StatusBadgeProps {
    tone?: StatusTone;
    children: ReactNode;
}

export function RecordsPageHeader({
    eyebrow,
    title,
    description,
    actions,
}: RecordsPageHeaderProps) {
    return (
        <div className="records-page-header">
            <div className="min-w-0">
                <p className="records-eyebrow">{eyebrow}</p>
                <h1 className="records-title">{title}</h1>
                <p className="records-description">{description}</p>
            </div>
            {actions && <div className="records-header-actions">{actions}</div>}
        </div>
    );
}

export function RecordsToolbar({
    children,
    actions,
    label = 'Filter records',
}: RecordsToolbarProps) {
    return (
        <section className="records-toolbar" aria-label={label}>
            <div className="records-toolbar-fields">{children}</div>
            {actions && <div className="records-toolbar-actions">{actions}</div>}
        </section>
    );
}

export function SchoolDataTable({
    caption,
    recordLabel,
    total,
    children,
    pagination,
    minWidthClassName = 'min-w-[48rem]',
    hint = 'Scroll horizontally to see every column.',
}: SchoolDataTableProps) {
    return (
        <section className="school-table-shell" aria-label={`${caption} panel`}>
            <div className="school-table-summary">
                <p aria-live="polite">
                    <strong>{total.toLocaleString()}</strong> {recordLabel}
                </p>
                <p className="school-table-hint">{hint}</p>
            </div>
            <div
                className="school-table-scroll"
                data-table-scroll
                tabIndex={0}
                aria-label={`${caption}; scroll horizontally for more columns`}
            >
                <table className={`table-glass w-full ${minWidthClassName}`}>
                    <caption className="sr-only">{caption}</caption>
                    {children}
                </table>
            </div>
            {pagination && pagination.length > 3 && (
                <div className="school-table-pagination">
                    <Pagination links={pagination} />
                </div>
            )}
        </section>
    );
}

export function TableEmptyState({
    colSpan,
    title,
    description,
    action,
}: TableEmptyStateProps) {
    return (
        <tr>
            <td colSpan={colSpan} className="school-table-empty-cell">
                <div className="school-table-empty">
                    <span className="school-table-empty-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                strokeWidth="1.5"
                                d="M3.75 5.25h16.5v13.5H3.75zM3.75 9.75h16.5M8.25 5.25v13.5"
                            />
                        </svg>
                    </span>
                    <p className="school-table-empty-title">{title}</p>
                    <p className="school-table-empty-description">
                        {description}
                    </p>
                    {action && <div className="mt-4">{action}</div>}
                </div>
            </td>
        </tr>
    );
}

export function StatusBadge({
    tone = 'neutral',
    children,
}: StatusBadgeProps) {
    return (
        <span className="school-status-badge" data-tone={tone}>
            <span className="school-status-dot" aria-hidden="true" />
            {children}
        </span>
    );
}
