<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardAcademicTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function setupAcademicData(): void
    {
        $current = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);

        AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => false,
        ]);

        Semester::create([
            'academic_year_id' => $current->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);

        Semester::create([
            'academic_year_id' => $current->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);
    }

    public function test_admin_dashboard_has_the_academic_snapshot(): void
    {
        $this->seedAll();
        $this->setupAcademicData();

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('academic.current_year')
                ->where('academic.current_year.name', '2025/2026')
                ->missing('academic.current_year.is_current')
                ->has('academic.active_semester')
                ->where('academic.active_semester.name', 'First Semester')
                ->count('academic.years', 2)
                ->count('academic.semesters', 2));
    }

    public function test_admin_dashboard_handles_no_academic_data(): void
    {
        $this->seedAll();

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('academic')
                ->where('academic.current_year', null)
                ->where('academic.active_semester', null)
                ->count('academic.years', 0)
                ->count('academic.semesters', 0));
    }

    public function test_dashboard_shortcut_updates_stay_on_the_dashboard(): void
    {
        $this->seedAll();
        $this->setupAcademicData();

        $active = Semester::where('is_active', true)->firstOrFail();
        $second = Semester::where('name', 'Second Semester')->firstOrFail();
        $current = AcademicYear::where('is_current', true)->firstOrFail();
        $past = AcademicYear::where('name', '2024/2025')->firstOrFail();

        // Switching the active semester from the dashboard returns there.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.semesters.update', $second), [
                'name' => $second->name,
                'starts_at' => $second->starts_at->toDateString(),
                'ends_at' => $second->ends_at->toDateString(),
                'is_active' => true,
                'from' => 'dashboard',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertFalse($active->refresh()->is_active);
        $this->assertTrue($second->refresh()->is_active);

        // Switching the current year from the dashboard returns there too.
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('academics.years.update', $past), [
                'name' => $past->name,
                'start_date' => $past->start_date->toDateString(),
                'end_date' => $past->end_date->toDateString(),
                'is_current' => true,
                'from' => 'dashboard',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertFalse($current->refresh()->is_current);
        $this->assertTrue($past->refresh()->is_current);
    }

    public function test_other_roles_do_not_get_the_academic_snapshot(): void
    {
        $this->seedAll();
        $this->setupAcademicData();

        foreach (['accountant', 'teacher', 'student', 'parent'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Dashboard')
                    ->where('role', $role)
                    ->missing('academic'));
        }
    }
}
