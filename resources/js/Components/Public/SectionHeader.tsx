import Reveal from '@/Components/Public/Reveal';
import { ThemeSettings } from '@/types';

export default function SectionHeader({
    theme,
    eyebrow,
    title,
    description,
    align = 'start',
}: {
    theme: ThemeSettings;
    eyebrow?: string;
    title: string;
    description?: string;
    align?: 'start' | 'center';
}) {
    return (
        <Reveal
            className={align === 'center' ? 'mx-auto max-w-3xl text-center' : ''}
        >
            {eyebrow && (
                <p className={`public-kicker ${align === 'center' ? 'justify-center' : ''}`}>
                    <span
                        className="h-px w-8"
                        style={{ backgroundColor: theme.accent_color }}
                        aria-hidden="true"
                    />
                    {eyebrow}
                </p>
            )}
            <h2 className={`public-section-title ${align === 'center' ? 'mx-auto' : ''}`}>
                {title}
            </h2>
            {description && (
                <p className={`public-section-lede ${align === 'center' ? 'mx-auto' : ''}`}>
                    {description}
                </p>
            )}
        </Reveal>
    );
}
