import { SelectHTMLAttributes } from 'react';

export default function Select({
    className = '',
    children,
    ...props
}: SelectHTMLAttributes<HTMLSelectElement>) {
    return (
        <select
            {...props}
            className={
                'rounded-xl border border-white/10 px-3.5 py-2.5 text-sm shadow-none focus:border-white/30 focus:outline-none focus:ring-2 focus:ring-white/10 ' +
                className
            }
        >
            {children}
        </select>
    );
}
