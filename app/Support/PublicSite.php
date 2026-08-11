<?php

namespace App\Support;

use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;

/**
 * Shared data for the multi-page public site (/, /about, /programs, /contact).
 *
 * Every page renders the same theme, asset URLs, live program list and live
 * student count, so a single builder keeps the controllers thin and the four
 * pages consistent with each other.
 */
class PublicSite
{
    /**
     * Theme + asset URLs only — for pages that do not need the grade list.
     *
     * @return array{theme: array<string, mixed>, assetUrls: array<string, string|null>}
     */
    public static function baseProps(): array
    {
        $theme = Setting::theme();

        // Resolve the active language (visitor cookie → school setting → legacy
        // content auto-detection) and overlay the Arabic twins on the copy.
        $lang = self::resolveLanguage($theme);
        $theme['lang'] = $lang;

        foreach (Setting::L10N_KEYS as $key) {
            if ($lang !== 'ar') {
                continue;
            }

            $arabic = (string) ($theme[$key.'_ar'] ?? '');
            $theme[$key] = $arabic !== '' ? $arabic : (string) ($theme[$key] ?? '');
        }

        // Prefer the live student count once the school has data.
        $studentCount = Student::query()->where('status', 'active')->count();

        if ($studentCount > 0) {
            $theme['stat_students_value'] = '+'.number_format($studentCount);
        }

        // Stored values arrive as strings ('1' / '0') — hand the frontend real
        // booleans so the visibility toggles can be read directly.
        foreach (['show_hero_stats', 'show_explore_section', 'show_stats_band', 'show_cta_band'] as $toggle) {
            $theme[$toggle] = filter_var($theme[$toggle] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        // The welcome section order is stored as CSV; expose a sanitized array
        // of the known content sections (hero always stays first).
        $theme['welcome_section_order'] = self::sectionOrder($theme['welcome_section_order'] ?? '');

        return [
            'theme' => $theme,
            'assetUrls' => Setting::assetUrls(),
        ];
    }

    /**
     * Build the props shared by every public page.
     *
     * @return array{theme: array<string, mixed>, assetUrls: array<string, string|null>, programs: list<array{name: string, classes: int}>}
     */
    public static function props(): array
    {
        return [
            ...self::baseProps(),
            'programs' => self::programs(),
        ];
    }

    /**
     * Resolve the active language of the public site. The visitor's own choice
     * (cookie set by the nav switcher) wins; otherwise the school's default
     * (site_language setting, when the admin has chosen one); otherwise legacy
     * auto-detection from the headline / tagline content.
     */
    public static function resolveLanguage(?array $theme = null): string
    {
        $cookie = request()->cookie('site_lang');

        if ($cookie === 'en' || $cookie === 'ar') {
            return $cookie;
        }

        $setting = Setting::get('site_language');

        if ($setting === 'en' || $setting === 'ar') {
            return $setting;
        }

        $theme ??= Setting::theme();
        $samples = [
            (string) ($theme['welcome_headline_1'] ?? ''),
            (string) ($theme['welcome_headline_2'] ?? ''),
            (string) ($theme['welcome_headline_3'] ?? ''),
            (string) ($theme['school_tagline'] ?? ''),
            (string) ($theme['welcome_description'] ?? ''),
        ];

        foreach ($samples as $sample) {
            if ($sample !== '' && Setting::isArabicText($sample)) {
                return 'ar';
            }
        }

        return 'en';
    }

    /**
     * Parse the stored welcome-section order into a sanitized array. Unknown
     * entries are dropped and duplicates collapsed; a fully empty result falls
     * back to the default order. The hero always leads — it carries the
     * floating nav and full-screen media — so it is pinned to the front here,
     * keeping the stored value, the exposed prop and the editor in agreement.
     *
     * @return list<string>
     */
    public static function sectionOrder(mixed $raw): array
    {
        $allowed = ['hero', 'explore', 'stats', 'cta'];
        $parts = is_array($raw)
            ? $raw
            : explode(',', (string) $raw);

        $order = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== '' && in_array($part, $allowed, true) && ! in_array($part, $order, true)) {
                $order[] = $part;
            }
        }

        if ($order === []) {
            return ['hero', 'explore', 'stats', 'cta'];
        }

        return array_values(array_unique(array_merge(['hero'], $order)));
    }

    /**
     * Build the SEO view-data for a public page (rendered server-side by the
     * root Blade view, so crawlers and link-unfurlers see it on first paint).
     *
     * @param  array<string, mixed>  $theme
     * @param  array<string, string|null>  $assetUrls
     * @return array{title: string, description: string, keywords: string, canonical: string, og: array<string, string|null>}
     */
    public static function seo(array $theme, array $assetUrls, string $title): array
    {
        $url = rtrim(url()->current(), '/');
        $description = (string) ($theme['meta_description'] ?? $theme['welcome_description'] ?? '');
        $image = $assetUrls['hero_image_path'] ?? $assetUrls['logo_path'] ?? null;

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => (string) ($theme['meta_keywords'] ?? ''),
            'canonical' => $url,
            'og' => [
                'type' => 'website',
                'site_name' => (string) ($theme['school_name'] ?? config('app.name')),
                'title' => $title,
                'description' => $description,
                'url' => $url,
                'image' => $image,
            ],
        ];
    }

    /**
     * Every distinct grade level that has classes, sorted by name.
     *
     * @return list<string>
     */
    public static function gradeLevels(): array
    {
        return SchoolClass::query()
            ->whereNotNull('grade_level')
            ->where('grade_level', '!=', '')
            ->distinct()
            ->orderBy('grade_level')
            ->pluck('grade_level')
            ->all();
    }

    /**
     * Distinct grade levels with their class counts, for the programs section.
     *
     * @return array<int, array{name: string, classes: int}>
     */
    private static function programs(): array
    {
        return SchoolClass::query()
            ->selectRaw('grade_level, COUNT(*) as class_count')
            ->whereNotNull('grade_level')
            ->where('grade_level', '!=', '')
            ->groupBy('grade_level')
            ->orderBy('grade_level')
            ->get()
            ->map(fn ($row) => [
                'name' => (string) $row->grade_level,
                'classes' => (int) $row->class_count,
            ])
            ->values()
            ->all();
    }
}
