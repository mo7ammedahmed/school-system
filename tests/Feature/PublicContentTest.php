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

class PublicContentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_public_content_manager_accessible_by_admin_only(): void
    {
        $this->actingAs($this->admin())
            ->get(route('public-content.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PublicContent/Edit')
                ->has('settings.explore_heading')
                ->has('settings.show_explore_section'));

        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('public-content.edit'))
            ->assertForbidden();
    }

    public function test_admin_can_update_public_content_copy(): void
    {
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'explore_heading' => 'Why families choose us',
                'about_heading' => 'The school with a heart',
                'programs_heading' => 'Our Class Levels',
                'contact_heading' => 'Say hello',
                'cta_heading' => 'Ready to join {school_name}?',
            ])
            ->assertRedirect(route('public-content.edit'));

        $this->assertSame('Why families choose us', Setting::get('explore_heading'));
        $this->assertSame('The school with a heart', Setting::get('about_heading'));
        $this->assertSame('Our Class Levels', Setting::get('programs_heading'));
        $this->assertSame('Say hello', Setting::get('contact_heading'));
    }

    public function test_admin_can_toggle_section_visibility(): void
    {
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'show_explore_section' => '0',
                'show_cta_band' => '0',
            ])
            ->assertRedirect(route('public-content.edit'));

        $this->assertSame('0', Setting::get('show_explore_section'));
        $this->assertSame('0', Setting::get('show_cta_band'));

        // Re-enable and confirm the stored value flips back.
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'show_explore_section' => '1',
            ])
            ->assertRedirect(route('public-content.edit'));

        $this->assertSame('1', Setting::get('show_explore_section'));
    }

    public function test_updated_content_flows_to_the_welcome_page(): void
    {
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'explore_heading' => 'Everything starts here',
                'explore_card_1_title' => 'Our beginnings',
            ]);

        $this->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.explore_heading', 'Everything starts here')
                ->where('theme.explore_card_1_title', 'Our beginnings')
                ->where('theme.show_explore_section', true))
            ->assertSee('Everything starts here', false);
    }

    public function test_disabled_sections_reach_pages_as_false_booleans(): void
    {
        $this->seedBase();

        Setting::set('show_stats_band', '0');

        $this->get(route('about'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About')
                ->where('theme.show_stats_band', false));
    }

    public function test_admin_can_reorder_welcome_sections(): void
    {
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'welcome_section_order' => ['cta', 'explore', 'stats', 'hero'],
            ])
            ->assertRedirect(route('public-content.edit'));

        // Stored sanitized: hero pinned first, the rest in the chosen order.
        $this->assertSame('hero,cta,explore,stats', Setting::get('welcome_section_order'));
    }

    public function test_welcome_page_exposes_ordered_sections(): void
    {
        $this->seedBase();

        Setting::set('welcome_section_order', 'cta,explore,stats,hero');

        $this->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.welcome_section_order', ['hero', 'cta', 'explore', 'stats']));
    }

    public function test_welcome_section_order_defaults_and_sanitizes(): void
    {
        $this->seedBase();

        // Default order applies before the admin saves anything.
        $this->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.welcome_section_order', ['hero', 'explore', 'stats', 'cta']));

        // Unknown entries are dropped and duplicates collapsed, hero stays first.
        Setting::set('welcome_section_order', 'stats,explore,bogus,stats,explore');

        $this->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.welcome_section_order', ['hero', 'stats', 'explore']));

        // A stored order without the hero still renders it first.
        Setting::set('welcome_section_order', 'cta,explore');

        $this->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.welcome_section_order', ['hero', 'cta', 'explore']));

        // An empty stored order falls back to the default.
        Setting::set('welcome_section_order', '');

        $this->get(route('welcome'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('theme.welcome_section_order', ['hero', 'explore', 'stats', 'cta']));
    }

    public function test_welcome_section_order_rejects_unknown_sections(): void
    {
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'welcome_section_order' => ['hero', 'footer', 'bogus'],
            ])
            ->assertSessionHasErrors(['welcome_section_order.1', 'welcome_section_order.2']);
    }

    public function test_overlong_copy_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->put(route('public-content.update'), [
                'explore_heading' => str_repeat('x', 501),
            ])
            ->assertSessionHasErrors('explore_heading');
    }

    private function seedBase(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingSeeder::class);
    }
}
