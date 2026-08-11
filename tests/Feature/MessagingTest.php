<?php

namespace Tests\Feature;

use App\Mail\StaffBroadcastMail;
use App\Models\Channel;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Notifications\StaffBroadcastNotification;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MessagingTest extends TestCase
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

    public function test_staff_can_open_the_messages_hub(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        Conversation::between($admin->id, $teacher->id)
            ->messages()
            ->create(['sender_id' => $admin->id, 'body' => 'Hello']);

        $this->actingAs($admin)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Messages/Index')
                ->has('threads', 1)
                ->has('staff')
                ->where('can_broadcast', true));
    }

    public function test_students_and_parents_are_blocked_from_messaging(): void
    {
        $this->seedAll();

        // Guest first — actingAs below persists for the rest of the test.
        $this->get(route('messages.index'))->assertRedirect(route('login'));

        foreach (['student', 'parent'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('messages.index'))
                ->assertForbidden();
        }
    }

    public function test_admin_can_message_a_teacher_creating_conversation_and_notification(): void
    {
        $this->seedAll();
        Notification::fake();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $response = $this->actingAs($admin)->postJson(route('messages.store'), [
            'recipient_id' => $teacher->id,
            'body' => 'Staff meeting at 10.',
        ]);

        $response->assertStatus(201);

        $this->assertSame(1, Conversation::count());
        $conversation = Conversation::first();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $admin->id,
            'body' => 'Staff meeting at 10.',
        ]);

        Notification::assertSentTo($teacher, NewMessageNotification::class);
        Notification::assertSentTo($teacher, function (NewMessageNotification $notification) use ($conversation, $teacher) {
            $data = $notification->toDatabase($teacher);

            return $data['conversation_id'] === $conversation->id
                && str_contains($data['preview'], 'Staff meeting');
        });
    }

    public function test_conversations_are_canonical_regardless_of_order(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $first = Conversation::between($admin->id, $teacher->id);
        $second = Conversation::between($teacher->id, $admin->id);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(min($admin->id, $teacher->id), $first->user_a_id);
    }

    public function test_cannot_message_a_student_or_yourself(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $student = $this->userWithRole('student');

        $this->actingAs($admin)
            ->postJson(route('messages.store'), ['recipient_id' => $student->id, 'body' => 'Hi'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('messages.store'), ['recipient_id' => $admin->id, 'body' => 'Hi me'])
            ->assertStatus(422);

        $this->assertSame(0, Conversation::count());
    }

    public function test_only_participants_can_read_a_conversation(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');
        $accountant = $this->userWithRole('accountant');

        $conversation = Conversation::between($admin->id, $teacher->id);
        $conversation->messages()->create(['sender_id' => $teacher->id, 'body' => 'Secret']);

        $this->actingAs($admin)
            ->getJson(route('messages.show', $conversation))
            ->assertOk()
            ->assertJsonCount(1, 'messages');

        $this->actingAs($accountant)
            ->getJson(route('messages.show', $conversation))
            ->assertForbidden();
    }

    public function test_threads_endpoint_reports_unread_counts_and_reads_mark(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $conversation = Conversation::between($admin->id, $teacher->id);
        $conversation->messages()->create(['sender_id' => $teacher->id, 'body' => 'One']);
        $conversation->messages()->create(['sender_id' => $teacher->id, 'body' => 'Two']);
        $conversation->update(['last_message_at' => now()]);

        $threads = $this->actingAs($admin)
            ->getJson(route('messages.threads'))
            ->assertOk()
            ->json('threads');

        $this->assertCount(1, $threads);
        $this->assertSame(2, $threads[0]['unread']);
        $this->assertSame('Two', $threads[0]['last_message']['body']);

        // Opening the conversation marks incoming messages read.
        $this->actingAs($admin)->getJson(route('messages.show', $conversation))->assertOk();

        $this->assertSame(0, Message::unreadCountFor($admin->id));
    }

    public function test_whitespace_only_bodies_are_rejected(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $this->actingAs($admin)
            ->postJson(route('messages.store'), [
                'recipient_id' => $teacher->id,
                'body' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'The message cannot be empty.');

        $this->assertSame(0, Message::count());
    }

    public function test_mark_read_endpoint_clears_unread_messages(): void
    {
        $this->seedAll();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $conversation = Conversation::between($admin->id, $teacher->id);
        $conversation->messages()->create(['sender_id' => $teacher->id, 'body' => 'One']);
        $conversation->messages()->create(['sender_id' => $teacher->id, 'body' => 'Two']);

        $this->assertSame(2, Message::unreadCountFor($admin->id));

        $this->actingAs($admin)
            ->postJson(route('messages.read', $conversation))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(0, Message::unreadCountFor($admin->id));

        // A non-participant cannot mark a conversation read.
        $accountant = $this->userWithRole('accountant');
        $this->actingAs($accountant)
            ->postJson(route('messages.read', $conversation))
            ->assertForbidden();
    }

    public function test_admin_can_broadcast_to_all_staff(): void
    {
        $this->seedAll();
        Notification::fake();
        Mail::fake();

        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');
        $accountant = $this->userWithRole('accountant');
        $student = $this->userWithRole('student');

        $this->actingAs($admin)
            ->post(route('messages.broadcast'), [
                'title' => 'Assembly Friday',
                'body' => 'Please be in the hall by 7:45.',
            ])
            ->assertRedirect();

        // The bell notification lands for every staff member (and never students).
        Notification::assertSentTimes(StaffBroadcastNotification::class, 3);
        Notification::assertSentTo($teacher, StaffBroadcastNotification::class);
        Notification::assertSentTo($accountant, StaffBroadcastNotification::class);
        Notification::assertNotSentTo($student, StaffBroadcastNotification::class);

        // …and every staff member gets the email too, carrying the same copy.
        Mail::assertSent(StaffBroadcastMail::class, 3);
        Mail::assertSent(StaffBroadcastMail::class, fn (StaffBroadcastMail $mail) => $mail->hasTo($admin->email)
            && $mail->title === 'Assembly Friday'
            && str_contains($mail->body, 'hall by 7:45'));
        Mail::assertSent(StaffBroadcastMail::class, fn (StaffBroadcastMail $mail) => $mail->hasTo($teacher->email));
        Mail::assertSent(StaffBroadcastMail::class, fn (StaffBroadcastMail $mail) => $mail->hasTo($accountant->email));
    }

    public function test_only_admins_can_broadcast(): void
    {
        $this->seedAll();

        $teacher = $this->userWithRole('teacher');

        $this->actingAs($teacher)
            ->post(route('messages.broadcast'), [
                'title' => 'Hey',
                'body' => 'Everyone',
            ])
            ->assertForbidden();
    }

    public function test_teacher_staff_sees_messages_nav_permission(): void
    {
        $this->seedAll();

        $teacher = $this->userWithRole('teacher');

        $this->actingAs($teacher)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Messages/Index')
                ->where('can_broadcast', false));
    }

    public function test_hub_lists_channels_for_every_staff_member(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');

        Channel::create(['name' => 'Staff Room', 'slug' => 'staff-room', 'description' => 'Everyone', 'is_default' => true]);

        $this->actingAs($admin)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Messages/Index')
                ->has('channels', 1)
                ->where('channels.0.name', 'Staff Room')
                ->where('channels.0.unread', 0));
    }

    public function test_channel_messages_flow_with_unread_and_read_receipts(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $channel = Channel::create(['name' => 'Staff Room', 'slug' => 'staff-room', 'description' => 'Everyone', 'is_default' => true]);
        $channel->ensureMember($admin);
        $channel->ensureMember($teacher);

        // Admin posts to the channel (no per-member notification spam).
        $this->actingAs($admin)
            ->postJson(route('messages.store'), ['channel_id' => $channel->id, 'body' => 'Morning all!'])
            ->assertStatus(201)
            ->assertJsonPath('channel_id', $channel->id);

        // Teacher's channel list shows the unread message.
        $channels = $this->actingAs($teacher)
            ->getJson(route('messages.channels'))
            ->assertOk()
            ->json('channels');

        $this->assertCount(1, $channels);
        $this->assertSame(1, $channels[0]['unread']);
        $this->assertSame('Morning all!', $channels[0]['last_message']['body']);

        // Teacher opens the channel: message delivered, cursor advanced, and
        // the admin sees "read by 1 of 1 other member" receipts.
        $payload = $this->actingAs($teacher)
            ->getJson(route('messages.channel-show', $channel))
            ->assertOk()
            ->json();

        $this->assertCount(1, $payload['messages']);
        $this->assertSame('Morning all!', $payload['messages'][0]['body']);
        $this->assertSame(1, $payload['messages'][0]['read_count']);
        $this->assertSame(2, $payload['messages'][0]['member_count']);

        // The unread badge cleared for the teacher.
        $channels = $this->actingAs($teacher)->getJson(route('messages.channels'))->json('channels');
        $this->assertSame(0, $channels[0]['unread']);

        // Teacher replies — the admin now has an unread message.
        $this->actingAs($teacher)
            ->postJson(route('messages.store'), ['channel_id' => $channel->id, 'body' => 'Good morning!'])
            ->assertStatus(201);

        $this->assertSame(1, Message::unreadCountFor($admin->id));
    }

    public function test_channel_access_follows_the_channel_audience(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');
        $accountant = $this->userWithRole('accountant');
        $student = $this->userWithRole('student');

        $finance = Channel::create(['name' => 'Finance', 'slug' => 'finance', 'description' => 'Billing', 'is_default' => true]);
        $finance->ensureMember($admin);

        // Teachers (no finance.view) and students (no messaging permission at
        // all) cannot read or post to the finance channel.
        $this->actingAs($teacher)->getJson(route('messages.channel-show', $finance))->assertForbidden();
        $this->actingAs($teacher)
            ->postJson(route('messages.store'), ['channel_id' => $finance->id, 'body' => 'sneaky'])
            ->assertForbidden();
        $this->actingAs($student)->getJson(route('messages.channels'))->assertForbidden();

        // The accountant qualifies (finance.view) and can open it — joining on
        // first access with their cursor at the newest message.
        $payload = $this->actingAs($accountant)
            ->getJson(route('messages.channel-show', $finance))
            ->assertOk()
            ->json();

        $this->assertSame('Finance', $payload['name']);
        $this->assertDatabaseHas('channel_members', [
            'channel_id' => $finance->id,
            'user_id' => $accountant->id,
        ]);
    }

    public function test_channel_unread_counts_and_mark_read_endpoint(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $channel = Channel::create(['name' => 'Staff Room', 'slug' => 'staff-room', 'description' => 'Everyone', 'is_default' => true]);
        $channel->ensureMember($admin);
        $channel->ensureMember($teacher);

        $channel->messages()->create(['sender_id' => $teacher->id, 'body' => 'One']);
        $channel->messages()->create(['sender_id' => $teacher->id, 'body' => 'Two']);

        $this->assertSame(2, Message::unreadCountFor($admin->id));

        $this->actingAs($admin)
            ->postJson(route('messages.channel-read', $channel))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(0, Message::unreadCountFor($admin->id));

        // A non-qualifying member (accountant is not a teacher) cannot mark a
        // teacher-only channel read.
        $accountant = $this->userWithRole('accountant');
        $teachers = Channel::create(['name' => 'Teachers', 'slug' => 'teachers', 'description' => 'Teaching staff', 'is_default' => true]);

        $this->actingAs($accountant)
            ->postJson(route('messages.channel-read', $teachers))
            ->assertForbidden();
    }

    public function test_snapshot_reports_the_newest_unread_dm(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $conversation = Conversation::between($admin->id, $teacher->id);
        $conversation->messages()->create(['sender_id' => $teacher->id, 'body' => 'New schedule draft is out.']);

        $this->actingAs($admin)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('latest_message.sender_name', $teacher->name)
            ->assertJsonPath('latest_message.body', 'New schedule draft is out.')
            ->assertJsonPath('latest_message.channel_name', null)
            ->assertJsonPath('latest_message.conversation_id', $conversation->id)
            ->assertJsonPath('latest_message.channel_id', null);
    }

    public function test_snapshot_reports_the_newest_unread_channel_message(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $channel = Channel::create(['name' => 'Staff Room', 'slug' => 'staff-room', 'description' => 'Everyone', 'is_default' => true]);
        $channel->ensureMember($admin);
        $channel->ensureMember($teacher);
        $channel->messages()->create(['sender_id' => $teacher->id, 'body' => 'Assembly moved to the big hall.']);

        $this->actingAs($admin)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('latest_message.sender_name', $teacher->name)
            ->assertJsonPath('latest_message.channel_name', 'Staff Room')
            ->assertJsonPath('latest_message.channel_id', $channel->id)
            ->assertJsonPath('latest_message.conversation_id', null)
            ->assertJsonPath('latest_message.body', 'Assembly moved to the big hall.');
    }

    public function test_students_never_get_a_latest_message(): void
    {
        $this->seedAll();

        $student = $this->userWithRole('student');

        $this->actingAs($student)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('latest_message', null);
    }

    public function test_idle_poll_never_resets_the_read_cursor(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');
        $teacher = $this->userWithRole('teacher');

        $channel = Channel::create(['name' => 'Staff Room', 'slug' => 'staff-room', 'description' => 'Everyone', 'is_default' => true]);
        $channel->ensureMember($admin);
        $channel->ensureMember($teacher);
        $channel->messages()->create(['sender_id' => $teacher->id, 'body' => 'One']);

        // Teacher reads everything — cursor sits at the newest message.
        $this->actingAs($teacher)->getJson(route('messages.channel-show', $channel))->assertOk();
        $this->assertSame(0, Message::unreadCountFor($teacher->id));

        // An idle poll (after_id beyond the newest) returns nothing and must
        // NOT reset the cursor — otherwise every message becomes unread again.
        $this->actingAs($teacher)
            ->getJson(route('messages.channel-show', $channel).'?after_id=999')
            ->assertOk()
            ->assertJsonCount(0, 'messages');

        $this->assertSame(0, Message::unreadCountFor($teacher->id));

        $channels = $this->actingAs($teacher)->getJson(route('messages.channels'))->json('channels');
        $this->assertSame(0, $channels[0]['unread']);
    }

    public function test_admin_qualifies_for_every_channel(): void
    {
        $this->seedAll();
        $admin = $this->userWithRole('admin');

        $teachers = Channel::create(['name' => 'Teachers', 'slug' => 'teachers', 'description' => 'Teaching staff', 'is_default' => true]);

        $this->actingAs($admin)
            ->getJson(route('messages.channel-show', $teachers))
            ->assertOk()
            ->assertJsonPath('name', 'Teachers');
    }
}
