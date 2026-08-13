import { ThemeSettings } from '@/types';

/**
 * Accreditation strip — real marks (not placeholder logos) shown small and
 * monochrome at the bottom of the public homepage only, per the design
 * system. Marks are rendered as text wordmarks so they stay crisp and
 * bilingual without shipping third-party logo assets.
 */
export default function Accreditations({ theme }: { theme: ThemeSettings }) {
    const isArabic = theme.lang === 'ar';

    const marks: Array<{ label: string; sub?: string }> = isArabic
        ? [
              { label: 'وزارة التعليم', sub: 'Ministry of Education' },
              { label: 'mada' },
              { label: 'PayTabs' },
              { label: 'Moyasar' },
          ]
        : [
              { label: 'Ministry of Education' },
              { label: 'mada' },
              { label: 'PayTabs' },
              { label: 'Moyasar' },
          ];

    return (
        <section className="public-accreditations" aria-label={isArabic ? 'اعتمادات وشركاء' : 'Accreditations and partners'}>
            <div className="public-accreditations-inner">
                <span className="public-accreditations-label">
                    {isArabic ? 'اعتمادات وشركاء' : 'Accredited & trusted'}
                </span>
                {marks.map((mark) => (
                    <span key={mark.label} className="public-accreditation-mark">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" aria-hidden="true">
                            <path
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"
                            />
                        </svg>
                        {mark.label}
                        {mark.sub && (
                            <span className="hidden text-[0.68rem] font-medium text-white/35 sm:inline">
                                {mark.sub}
                            </span>
                        )}
                    </span>
                ))}
            </div>
        </section>
    );
}
