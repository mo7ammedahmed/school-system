import { ButtonHTMLAttributes } from 'react';

export default function DangerButton({
    className = '',
    disabled,
    children,
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement>) {
    return (
        <button
            {...props}
            className={
                `inline-flex items-center gap-2 rounded-full bg-[var(--app-danger)] px-5 py-2.5 text-sm font-semibold text-black transition duration-150 ease-in-out hover:bg-[var(--primitive-color-danger-500)] focus:outline-none focus:ring-2 focus:ring-[var(--app-danger)] focus:ring-offset-2 focus:ring-offset-black active:opacity-90 ${
                    disabled && 'cursor-not-allowed opacity-40'
                } ` + className
            }
            disabled={disabled}
        >
            {children}
        </button>
    );
}
