<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.url', 'http://localhost');
        URL::forceRootUrl('http://localhost');
    }

    private function seedBase(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);
    }

    private function admin(): User
    {
        $this->seedBase();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_public_pages_render_meta_description_and_keywords(): void
    {
        $this->seedBase();

        $this->get(route('welcome'))
            ->assertOk()
            ->assertSee('A nurturing environment where every student discovers their potential.', false)
            ->assertSee('school, education, enrollment, learning', false);
    }

    public function test_about_page_renders_open_graph_and_canonical_tags(): void
    {
        $this->seedBase();

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('property="og:type" content="website"', false)
            ->assertSee('property="og:title" content="About — Al Noor School"', false)
            ->assertSee('property="og:site_name" content="Al Noor School"', false)
            ->assertSee('rel="canonical" href="http://localhost/about"', false)
            ->assertSee('property="og:url" content="http://localhost/about"', false)
            ->assertSee('name="twitter:card" content="summary"', false);
    }

    public function test_sitemap_lists_all_public_pages(): void
    {
        $this->seedBase();

        // A grade level drives the live per-grade program URLs in the sitemap.
        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
        SchoolClass::create([
            'academic_year_id' => $year->id,
            'name' => 'Grade 5-A',
            'grade_level' => 'Grade 5',
            'capacity' => 30,
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>http://localhost/</loc>', false)
            ->assertSee('<loc>http://localhost/about</loc>', false)
            ->assertSee('<loc>http://localhost/programs</loc>', false)
            ->assertSee('<loc>http://localhost/contact</loc>', false)
            ->assertSee('<loc>http://localhost/programs/Grade%205</loc>', false)
            ->assertDontSee('/dashboard', false)
            ->assertDontSee('/invoices', false);
    }

    public function test_robots_txt_allows_public_pages_and_points_to_sitemap(): void
    {
        $this->seedBase();

        $this->get(route('robots'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('User-agent: *', false)
            ->assertSee('Allow: /about$', false)
            ->assertSee('Allow: /programs$', false)
            ->assertSee('Allow: /contact$', false)
            ->assertSee('Disallow: /', false)
            ->assertSee('Sitemap: http://localhost/sitemap.xml', false);
    }

    public function test_theme_update_persists_seo_fields(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), [
                'school_name' => 'Green Valley School',
                'primary_color' => '#123456',
                'secondary_color' => '#abcdef',
                'accent_color' => '#fedcba',
                'meta_description' => 'Rigorous academics in a caring community.',
                'meta_keywords' => 'school, Riyadh, enrollment, curriculum',
            ])
            ->assertRedirect(route('theme.edit'));

        $this->assertSame(
            'Rigorous academics in a caring community.',
            Setting::get('meta_description'),
        );
        $this->assertSame(
            'school, Riyadh, enrollment, curriculum',
            Setting::get('meta_keywords'),
        );
    }
}
