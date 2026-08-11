<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Notifications\SystemAlertNotification;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    public function test_authenticated_users_can_view_the_notifications_page(): void
    {
        $this->seedAll();

        $student = $this->userWithRole('student');
        $student->notify(new SystemAlertNotification('Welcome', 'Hello there'));

        $this->actingAs($student)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->has('notifications.data', 1)
                ->where('unread_count', 1));
    }

    public function test_unread_counts_are_shared_on_every_authenticated_page(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $admin->notify(new SystemAlertNotification('Test', 'One'));
        $admin->notify(new SystemAlertNotification('Test', 'Two'));
        $admin->notifications()->first()->markAsRead();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('bell', fn (Assert $n) => $n
                    ->where('unread', 1)
                    ->where('notifications', 1)
                    ->where('messages', 0)
                    ->has('recent', 2)
                    ->has('latest_message')
                    ->has('pending')));
    }

    public function test_notification_urls_are_normalised_to_relative_paths(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $admin->notify(new SystemAlertNotification('Test', 'Body', 'http://localhost:8123/leads?status=new'));

        $this->actingAs($admin)
            ->getJson(route('notifications.poll'))
            ->assertJsonPath('recent.0.url', '/leads?status=new');
    }

    public function test_poll_endpoint_returns_counts_and_recent(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $admin->notify(new SystemAlertNotification('Test', 'Unread'));

        $this->actingAs($admin)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJson([
                'notifications' => 1,
                'messages' => 0,
            ])
            ->assertJsonPath('recent.0.title', 'Test');
    }

    public function test_mark_a_single_notification_read(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $admin->notify(new SystemAlertNotification('Test', 'Unread'));

        $notification = $admin->notifications()->first();

        $this->actingAs($admin)
            ->postJson(route('notifications.read', $notification))
            ->assertOk();

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_cannot_read_someone_elses_notification(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $admin->notify(new SystemAlertNotification('Test', 'Private'));
        $notification = $admin->notifications()->first();

        $this->actingAs($teacher)
            ->postJson(route('notifications.read', $notification))
            ->assertForbidden();
    }

    public function test_mark_all_read(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $admin->notify(new SystemAlertNotification('One', 'x'));
        $admin->notify(new SystemAlertNotification('Two', 'y'));

        $this->actingAs($admin)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_new_lead_notifies_the_leads_managers(): void
    {
        $this->seedAll();
        Notification::fake();

        $admin = $this->userWithRole('admin');

        $this->post(route('leads.store'), [
            'name' => 'Sarah Ahmed',
            'email' => 'sarah@example.com',
            'phone' => '0551234567',
            'grade_level' => 'Grade 5',
        ])->assertRedirect();

        Notification::assertSentTo($admin, SystemAlertNotification::class);
        Notification::assertSentTo($admin, function (SystemAlertNotification $notification): bool {
            return $notification->title === 'New enrollment lead'
                && str_contains($notification->body, 'Sarah Ahmed');
        });
    }

    public function test_marking_an_invoice_paid_notifies_finance(): void
    {
        $this->seedAll();
        Notification::fake();

        $admin = $this->userWithRole('admin');
        $accountant = $this->userWithRole('accountant');
        $teacher = $this->userWithRole('teacher');

        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_number' => 'S-NOTIF-1',
            'first_name' => 'Notif',
            'last_name' => 'Student',
            'status' => 'active',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-NOTIF-1',
            'student_id' => $student->id,
            'semester_id' => $semester->id,
            'amount' => 1000,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('invoices.mark-paid', $invoice), ['payment_method' => 'cash'])
            ->assertRedirect();

        Notification::assertSentTo($admin, SystemAlertNotification::class);
        Notification::assertSentTo($accountant, SystemAlertNotification::class);
        // The teacher has no finance.view — no notification.
        Notification::assertNotSentTo($teacher, SystemAlertNotification::class);
    }
}
