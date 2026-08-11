import { ThemeSettings } from '@/types';

export default function StatsBand({ theme }: { theme: ThemeSettings }) {
    if (!theme.show_stats_band) return null;

    const stats = [
        { value: theme.stat_students_value, label: theme.stat_students_label },
        { value: theme.stat_years_value, label: theme.stat_years_label },
        { value: theme.stat_pass_rate_value, label: theme.stat_pass_rate_label },
    ];

    return (
        <section className="public-proof-band" aria-label={theme.lang === 'ar' ? 'أرقام المدرسة' : 'School at a glance'}>
            <div className="public-container grid gap-8 sm:grid-cols-3 sm:gap-0">
                {stats.map((stat, index) => (
                    <div key={stat.label} className="public-stat">
                        <span className="public-stat-index" aria-hidden="true">
                            {String(index + 1).padStart(2, '0')}
                        </span>
                        <p className="public-stat-value">{stat.value}</p>
                        <p className="public-stat-label">{stat.label}</p>
                    </div>
                ))}
            </div>
        </section>
    );
}
