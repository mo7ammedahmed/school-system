<?php

namespace App\Http\Controllers;

use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Support\PublicSite;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    /**
     * The public "About" page — school story + why-choose-us.
     */
    public function about(): Response
    {
        $props = PublicSite::props();
        $title = self::pageTitle($props['theme'], 'about_eyebrow');

        return Inertia::render('Public/About', $props)
            ->withViewData(['seo' => PublicSite::seo($props['theme'], $props['assetUrls'], $title)]);
    }

    /**
     * The public "Programs" page — grade levels offered.
     */
    public function programs(): Response
    {
        $props = PublicSite::props();
        $title = self::pageTitle($props['theme'], 'programs_eyebrow');

        return Inertia::render('Public/Programs', $props)
            ->withViewData(['seo' => PublicSite::seo($props['theme'], $props['assetUrls'], $title)]);
    }

    /**
     * The public "Contact" page — school details + the lead-capture form.
     */
    public function contact(): Response
    {
        $props = PublicSite::props();
        $title = self::pageTitle($props['theme'], 'contact_eyebrow');

        return Inertia::render('Public/Contact', $props)
            ->withViewData(['seo' => PublicSite::seo($props['theme'], $props['assetUrls'], $title)]);
    }

    /**
     * "{Page} — {School}" in the active language, e.g. "About — Al Noor School"
     * or "من نحن — مدرسة النور". The eyebrow key resolves per language.
     *
     * @param  array<string, mixed>  $theme
     */
    private static function pageTitle(array $theme, string $eyebrowKey): string
    {
        $page = (string) ($theme[$eyebrowKey] ?? '');
        $school = (string) ($theme['school_name'] ?? '');

        return trim($page.' — '.$school, ' —');
    }

    /**
     * A public per-grade page — every class in the grade with its subjects
     * and teachers, straight from the live class_subject assignments.
     */
    public function programShow(string $grade): Response
    {
        $grade = trim($grade);

        if ($grade === '') {
            abort(404);
        }

        $classes = SchoolClass::query()
            ->where('grade_level', $grade)
            ->with([
                'classSubjects' => fn ($q) => $q->whereNotNull('subject_id'),
                'classSubjects.subject',
                'classSubjects.teacher',
            ])
            ->withCount(['enrollments as students_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();

        if ($classes->isEmpty()) {
            abort(404);
        }

        $props = PublicSite::baseProps();
        $props['grade'] = $grade;
        $props['classes'] = $classes->map(fn (SchoolClass $class) => [
            'id' => $class->id,
            'name' => $class->name,
            'room' => $class->room,
            'capacity' => $class->capacity,
            'students_count' => (int) $class->students_count,
            'subjects' => $class->classSubjects
                ->sortBy(fn (ClassSubject $cs) => $cs->subject?->name ?? '')
                ->map(fn (ClassSubject $cs) => [
                    'subject_id' => $cs->subject_id,
                    'subject_name' => $cs->subject?->name,
                    'subject_code' => $cs->subject?->code,
                    'teacher_name' => $cs->teacher?->full_name,
                ])
                ->values()
                ->all(),
        ])->values()->all();
        $props['subjects'] = $this->aggregateSubjects($classes);

        $title = $grade.' — '.$props['theme']['school_name'];

        return Inertia::render('Public/ProgramShow', $props)
            ->withViewData(['seo' => PublicSite::seo($props['theme'], $props['assetUrls'], $title)]);
    }

    /**
     * Aggregate subjects across the grade's classes: each subject with its
     * distinct teachers and the class names it is taught in.
     *
     * @param  Collection<int, SchoolClass>  $classes
     * @return list<array{subject_id: int, subject_name: string, subject_code: string|null, teachers: list<string>, class_names: list<string>}>
     */
    private function aggregateSubjects($classes): array
    {
        $subjects = [];

        foreach ($classes as $class) {
            foreach ($class->classSubjects as $cs) {
                $name = $cs->subject?->name;

                if (! $name) {
                    continue;
                }

                $id = (int) $cs->subject_id;

                if (! isset($subjects[$id])) {
                    $subjects[$id] = [
                        'subject_id' => $id,
                        'subject_name' => $name,
                        'subject_code' => $cs->subject?->code,
                        'teachers' => [],
                        'class_names' => [],
                    ];
                }

                $teacher = $cs->teacher?->full_name;
                if ($teacher && ! in_array($teacher, $subjects[$id]['teachers'], true)) {
                    $subjects[$id]['teachers'][] = $teacher;
                }

                if (! in_array($class->name, $subjects[$id]['class_names'], true)) {
                    $subjects[$id]['class_names'][] = $class->name;
                }
            }
        }

        usort($subjects, fn ($a, $b) => strcmp((string) $a['subject_name'], (string) $b['subject_name']));

        return array_values($subjects);
    }

    /**
     * XML sitemap for search engines — every public URL with a canonical base.
     */
    public function sitemap(): HttpResponse
    {
        $base = rtrim(url('/'), '/');

        $pages = [
            ['loc' => $base.'/', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $base.'/about', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $base.'/programs', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $base.'/contact', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ];

        $urls = '';
        foreach ($pages as $page) {
            $urls .= '    <url>'
                .'<loc>'.e($page['loc']).'</loc>'
                .'<changefreq>'.$page['changefreq'].'</changefreq>'
                .'<priority>'.$page['priority'].'</priority>'
                ."</url>\n";
        }

        // Live per-grade pages — one URL per grade level with classes.
        foreach (PublicSite::gradeLevels() as $grade) {
            $urls .= '    <url>'
                .'<loc>'.e($base.'/programs/'.rawurlencode($grade)).'</loc>'
                .'<changefreq>monthly</changefreq>'
                .'<priority>0.7</priority>'
                ."</url>\n";
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            .$urls
            ."</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * robots.txt — allow the public pages, keep everything else out of the
     * index, and point crawlers at the sitemap.
     */
    public function robots(): HttpResponse
    {
        $base = rtrim(url('/'), '/');

        $txt = implode("\n", [
            'User-agent: *',
            'Allow: /$',
            'Allow: /about$',
            'Allow: /programs$',
            'Allow: /contact$',
            'Allow: /sitemap.xml',
            'Disallow: /',
            '',
            'Sitemap: '.$base.'/sitemap.xml',
            '',
        ]);

        return response($txt, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
