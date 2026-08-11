import { LabelHTMLAttributes } from 'react';

export default function InputLabel({
    value,
    className = '',
    children,
    ...props
}: LabelHTMLAttributes<HTMLLabelElement> & { value?: string }) {
    return (
        <label
            {...props}
            className={
                `mb-1.5 block text-[13px] font-medium tracking-wide text-white/70 ` +
                className
            }
        >
            {value ? value : children}
        </label>
    );
}
