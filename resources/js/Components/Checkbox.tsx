import { InputHTMLAttributes } from 'react';

export default function Checkbox({
    className = '',
    ...props
}: InputHTMLAttributes<HTMLInputElement>) {
    return (
        <input
            {...props}
            type="checkbox"
            className={
                'rounded border-white/20 bg-white/5 text-[var(--app-accent)] shadow-none focus:ring-[var(--app-accent)] focus:ring-offset-0 ' +
                className
            }
        />
    );
}
