<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Named permissions used by policies/middleware across the app.
     */
    public const PERMISSIONS = [
        'users.manage',
        'classes.manage',
        'subjects.manage',
        'students.manage',
        'teachers.manage',
        'enrollments.manage',
        'theme.manage',
        // Phase 9 — academic setup (years, semesters, class-subject assignments).
        'academics.manage',
        'class-subjects.manage',
        // Phase 5 — finance & payments.
        'fee-plans.manage',
        'invoices.manage',
        'finance.view',
        'payments.pay',
        'gateway.manage',
        // Admin-only release notes (not part of the main nav).
        'releases.view',
        // Admin-only server-side audit trail (grades, invoices, students, payments).
        'audit.view',
        // PDPL privacy settings — national ID collection toggle + stored-ID count.
        'privacy.manage',
        // Phase 6 — course materials & quizzes.
        'materials.manage',
        'materials.view',
        'quizzes.manage',
        'quizzes.take',
        'quizzes.grade',
        // Phase 7 — attendance, grades & exports.
        'attendance.manage',
        'attendance.view',
        'grades.manage',
        'grades.view',
        'reports.view',
        // Phase 10 — guardians (parents) management.
        'guardians.manage',
        // Phase 8 — leads, announcements, timetable & dashboard.
        'leads.manage',
        'announcements.manage',
        'timetable.manage',
        'timetable.view',
        // Exams calendar.
        'exams.manage',
        'exams.view',
        // Notifications & staff messaging (students/parents excluded).
        'messages.manage',
        'messages.broadcast',
    ];

    /**
     * Permission grants per role. Roles not listed here get nothing.
     *
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        'admin' => self::PERMISSIONS,
        'accountant' => ['finance.view', 'reports.view', 'messages.manage'],
        'teacher' => [
            'materials.manage',
            'quizzes.manage',
            'quizzes.grade',
            'attendance.manage',
            'grades.manage',
            'timetable.view',
            'exams.manage',
            'exams.view',
            'messages.manage',
        ],
        'student' => [
            'payments.pay',
            'materials.view',
            'quizzes.take',
            'attendance.view',
            'grades.view',
            'timetable.view',
            'exams.view',
        ],
        'parent' => [
            'payments.pay',
            'attendance.view',
            'grades.view',
            'timetable.view',
            'exams.view',
        ],
    ];

    /**
     * Seed permissions and grant them to roles.
     */
    public function run(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // The registrar caches the permission list; flush it so the freshly
        // created permissions are visible when granting them below.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLE_PERMISSIONS as $role => $permissions) {
            Role::findByName($role, 'web')->givePermissionTo($permissions);
        }
    }
}
