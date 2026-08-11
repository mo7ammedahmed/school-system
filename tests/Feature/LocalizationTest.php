<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_visitor_cookie_selects_arabic_content(): void
    {
        $this->seedBase();

        $this->withUnencryptedCookie('site_lang', 'ar')
            ->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.lang', 'ar')
                ->where('theme.school_name', 'مدرسة النور')
                ->where('theme.welcome_headline_1', 'التعلم')
                ->where('theme.about_heading', 'نصنع الغد اليوم')
                ->where('theme.nav_home', 'الرئيسية'));
    }

    public function test_english_cookie_keeps_english_even_with_arabic_content(): void
    {
        $this->seedBase();

        Setting::set('welcome_headline_1', 'مرحبا');
        Setting::set('welcome_headline_2', 'بالعالم');
        Setting::set('welcome_headline_3', 'مرة أخرى');

        $this->withUnencryptedCookie('site_lang', 'en')
            ->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.lang', 'en')
                ->where('theme.welcome_headline_1', 'مرحبا'));
    }

    public function test_site_language_setting_selects_language_without_cookie(): void
    {
        $this->seedBase();

        Setting::set('site_language', 'ar');

        $this->get(route('about'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About')
                ->where('theme.lang', 'ar')
                ->where('theme.about_heading', 'نصنع الغد اليوم'));
    }

    public function test_cookie_overrides_school_setting(): void
    {
        $this->seedBase();

        Setting::set('site_language', 'ar');

        $this->withUnencryptedCookie('site_lang', 'en')
            ->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.lang', 'en')
                ->where('theme.school_name', 'Al Noor School'));
    }

    public function test_legacy_content_auto_detection_flips_to_arabic(): void
    {
        $this->seedBase();

        // No cookie, no site_language setting — Arabic headline content
        // auto-detects the language (v1.32 behavior preserved).
        Setting::set('welcome_headline_1', 'التعلم');
        Setting::set('welcome_headline_2', 'بلا');
        Setting::set('welcome_headline_3', 'حدود');

        $this->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.lang', 'ar'));
    }

    public function test_arabic_values_flow_to_page_headers_and_nav(): void
    {
        $this->seedBase();

        $this->withUnencryptedCookie('site_lang', 'ar')
            ->get(route('about'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About')
                ->where('theme.about_eyebrow', 'من نحن')
                ->where('theme.about_why_heading', 'مكان للنجاح')
                ->where('theme.about_feature_1_title', 'تعليم قوي')
                ->where('theme.cta_heading', 'جاهز للانضمام إلى {school_name}؟')
                ->where('theme.cta_text', 'سجّل الآن'));
    }

    public function test_admin_can_save_arabic_public_content(): void
    {
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'explore_heading_ar' => 'عنوان عربي جديد',
                'about_feature_2_title_ar' => 'مجتمع داعم',
                'cta_body_ar' => 'نص عربي للدعوة',
            ])
            ->assertRedirect(route('public-content.edit'));

        $this->assertSame('عنوان عربي جديد', Setting::get('explore_heading_ar'));

        // The saved Arabic shows on the live page for Arabic visitors.
        $this->withUnencryptedCookie('site_lang', 'ar')
            ->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.explore_heading', 'عنوان عربي جديد'));

        // English visitors still see the English value.
        $this->withUnencryptedCookie('site_lang', 'en')
            ->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.explore_heading', 'Everything you need to know'));
    }

    public function test_theme_saves_site_language_and_arabic_fields(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), [
                'school_name' => 'Al Noor School',
                'primary_color' => '#123456',
                'secondary_color' => '#abcdef',
                'accent_color' => '#fedcba',
                'site_language' => 'ar',
                'school_name_ar' => 'مدرسة النور الدولية',
                'welcome_headline_1_ar' => 'التميز',
            ])
            ->assertRedirect(route('theme.edit'));

        $this->assertSame('ar', Setting::get('site_language'));
        $this->assertSame('مدرسة النور الدولية', Setting::get('school_name_ar'));
        $this->assertSame('التميز', Setting::get('welcome_headline_1_ar'));

        // The school default now applies without any cookie.
        $this->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.school_name', 'مدرسة النور الدولية'));
    }

    public function test_small_labels_localize(): void
    {
        $this->seedBase();

        $this->withUnencryptedCookie('site_lang', 'ar')
            ->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.learn_more', 'اعرف المزيد')
                ->where('theme.scroll_cue', 'مرّر')
                ->where('theme.form_name', 'الاسم الكامل')
                ->where('theme.program_detail_intro', '{count} فصول تُعقد هذا العام، وكل ما يُدرَّس فيها.'));
    }

    public function test_theme_rejects_invalid_language(): void
    {
        $this->actingAs($this->admin())
            ->put(route('theme.update'), [
                'school_name' => 'X',
                'primary_color' => '#123456',
                'secondary_color' => '#abcdef',
                'accent_color' => '#fedcba',
                'site_language' => 'fr',
            ])
            ->assertSessionHasErrors('site_language');
    }
}
