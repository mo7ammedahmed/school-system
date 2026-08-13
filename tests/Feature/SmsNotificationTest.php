<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\SmsDelivery;
use App\Models\User;
use App\Notifications\ParentAlertNotification;
use App\Services\Sms\TaqnyatSmsProvider;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsNotificationTest extends TestCase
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

    public function test_sms_channel_records_a_delivered_delivery_for_the_log_provider(): void
    {
        $this->seedAll();

        $parent = $this->userWithRole('parent');
        Guardian::create([
            'user_id' => $parent->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'phone' => '+966500000000',
        ]);

        $parent->notify(new ParentAlertNotification('Test', 'Hello from the school'));

        $this->assertDatabaseHas('sms_deliveries', [
            'notifiable_id' => $parent->id,
            'notifiable_type' => User::class,
            'phone' => '+966500000000',
            'provider' => 'log',
            'status' => SmsDelivery::STATUS_DELIVERED,
            'message' => 'Hello from the school',
        ]);
    }

    public function test_sms_channel_skips_notifiables_without_a_phone(): void
    {
        $this->seedAll();

        // Parent account without a linked guardian → no phone to send to.
        $parent = $this->userWithRole('parent');
        $parent->notify(new ParentAlertNotification('Test', 'Hello'));

        $this->assertDatabaseCount('sms_deliveries', 0);
        // The bell notification still landed.
        $this->assertSame(1, $parent->notifications()->count());
    }

    public function test_failed_sms_is_recorded_in_the_delivery_log(): void
    {
        $this->seedAll();
        config()->set('sms.provider', 'unifonic');
        config()->set('sms.unifonic.app_sid', 'test-sid');

        Http::fake(['el.cloud.unifonic.com/*' => Http::response([], 500)]);

        $parent = $this->userWithRole('parent');
        Guardian::create([
            'user_id' => $parent->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'phone' => '+966500000000',
        ]);

        $parent->notify(new ParentAlertNotification('Test', 'Hello from the school'));

        $this->assertDatabaseHas('sms_deliveries', [
            'phone' => '+966500000000',
            'provider' => 'unifonic',
            'status' => SmsDelivery::STATUS_FAILED,
        ]);

        $delivery = SmsDelivery::first();
        $this->assertStringContainsString('HTTP 500', (string) $delivery->error);
    }

    public function test_unifonic_success_records_the_external_id(): void
    {
        $this->seedAll();
        config()->set('sms.provider', 'unifonic');
        config()->set('sms.unifonic.app_sid', 'test-sid');

        Http::fake(['el.cloud.unifonic.com/*' => Http::response([
            'success' => true,
            'messageID' => 'MSG-123',
        ], 200)]);

        $parent = $this->userWithRole('parent');
        Guardian::create([
            'user_id' => $parent->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'phone' => '+966500000000',
        ]);

        $parent->notify(new ParentAlertNotification('Test', 'Hello from the school'));

        $this->assertDatabaseHas('sms_deliveries', [
            'phone' => '+966500000000',
            'provider' => 'unifonic',
            'status' => SmsDelivery::STATUS_DELIVERED,
            'external_id' => 'MSG-123',
        ]);
    }

    public function test_route_notification_for_sms_uses_the_linked_guardian_phone(): void
    {
        $this->seedAll();

        $parent = $this->userWithRole('parent');
        $this->assertNull($parent->routeNotificationForSms());

        Guardian::create([
            'user_id' => $parent->id,
            'first_name' => 'Guardian',
            'last_name' => 'One',
            'phone' => '+966599999999',
        ]);

        $this->assertSame('+966599999999', $parent->fresh()->routeNotificationForSms());
    }

    public function test_taqnyat_provider_is_configured_only_with_a_token(): void
    {
        config()->set('sms.taqnyat.token', '');

        $this->assertFalse(app(TaqnyatSmsProvider::class)->isConfigured());

        config()->set('sms.taqnyat.token', 'secret');

        $this->assertTrue(app(TaqnyatSmsProvider::class)->isConfigured());
    }
}
