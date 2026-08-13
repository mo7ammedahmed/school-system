<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Automatic alert to a student's parent (the design document's real-time
 * parent notifications: absence, grade posted, invoice issued, new
 * announcement). Lands in the parent's bell AND is delivered by SMS to
 * their linked guardian phone when one exists.
 */
class ParentAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', SmsChannel::class];
    }

    /**
     * The SMS text — short, plain, and complete on its own.
     */
    public function toSms(object $notifiable): string
    {
        return $this->body;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'parent-alert',
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ];
    }
}
