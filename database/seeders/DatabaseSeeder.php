<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            SettingSeeder::class,
            AcademicCoreDemoSeeder::class,
        ]);

        // Default admin account for local development (safe to re-seed).
        $admin = User::firstOrCreate(
            ['email' => 'admin@school.test'],
            [
                'name' => 'School Admin',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole('admin');

        // Staff chat + starter notifications (no-ops when already seeded).
        $this->call(DemoMessagingSeeder::class);
    }
}
