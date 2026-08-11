<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\ChannelMember;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\StaffBroadcastNotification;
use App\Notifications\SystemAlertNotification;
use Illuminate\Database\Seeder;

/**
 * A little starter chat + a couple of notifications so a fresh install opens
 * with something already in the bell and the Messages hub.
 */
class DemoMessagingSeeder extends Seeder
{
    public function run(): void
    {
        if (Conversation::exists()) {
            return;
        }

        $admin = User::where('email', 'admin@school.test')->first();
        $teacher = User::where('email', 'teacher@school.test')->first();
        $accountant = User::where('email', 'accountant@school.test')->first();

        if (! $admin || ! $teacher) {
            return;
        }

        // One realistic admin ↔ teacher thread.
        $conversation = Conversation::between($admin->id, $teacher->id);

        $conversation->messages()->create([
            'sender_id' => $admin->id,
            'body' => 'Welcome! Use this space for anything school-related — schedule changes, coverage, student notes.',
            'read_at' => now(),
            'created_at' => now()->subMinutes(40),
        ]);
        $conversation->messages()->create([
            'sender_id' => $teacher->id,
            'body' => 'Thanks! Just a heads-up — I will be taking Grade 5-A to the science lab on Wednesday.',
            'read_at' => now(),
            'created_at' => now()->subMinutes(35),
        ]);

        $conversation->update(['last_message_at' => now()->subMinutes(35)]);

        // A broadcast so every staff member opens with a bell notification.
        $staff = User::permission('messages.manage')->get();
        foreach ($staff as $member) {
            $member->notify(new StaffBroadcastNotification(
                'Welcome to staff messaging',
                'This is the internal chat between the admin and the teaching staff. Replies land in your Messages screen in real time.',
                $admin->name,
            ));
        }

        // And a system alert on the finance side so the accountant sees one too.
        if ($accountant) {
            $accountant->notify(new SystemAlertNotification(
                'Welcome to notifications',
                'You will get a ping here whenever an invoice is paid or a payment lands.',
                null,
            ));
        }

        $this->channels($admin, $teacher);
    }

    /**
     * Default staff channels + membership + a starter thread. Guarded on
     * Channel::exists() so re-seeding an existing install just adds these.
     */
    private function channels(User $admin, User $teacher): void
    {
        if (Channel::exists()) {
            return;
        }

        $staffRoom = Channel::create([
            'name' => 'Staff Room',
            'slug' => 'staff-room',
            'description' => 'General staff chatter — everyone is here.',
            'is_default' => true,
        ]);
        Channel::create([
            'name' => 'Teachers',
            'slug' => 'teachers',
            'description' => 'Teaching staff only.',
            'is_default' => true,
        ]);
        Channel::create([
            'name' => 'Finance',
            'slug' => 'finance',
            'description' => 'Billing, invoices and payments.',
            'is_default' => true,
        ]);

        // Everyone on staff joins the channels they qualify for.
        foreach (User::permission('messages.manage')->get() as $member) {
            foreach (Channel::all() as $channel) {
                if ($channel->qualifies($member)) {
                    $channel->ensureMember($member);
                }
            }
        }

        // A couple of starter messages in #staff-room.
        $staffRoom->messages()->create([
            'sender_id' => $admin->id,
            'body' => 'Welcome to #staff-room! Team announcements, quick questions and office chat live here.',
            'created_at' => now()->subMinutes(30),
        ]);
        $staffRoom->messages()->create([
            'sender_id' => $teacher->id,
            'body' => 'Morning everyone — do not forget the assembly is at 7:45 on Friday.',
            'created_at' => now()->subMinutes(25),
        ]);

        // Everyone is caught up on the starter thread except for the newest
        // message, so the channel unread badges have something to show.
        $newest = $staffRoom->messages()->max('id');
        ChannelMember::query()
            ->where('channel_id', $staffRoom->id)
            ->update(['last_read_message_id' => $newest - 1]);
    }
}
