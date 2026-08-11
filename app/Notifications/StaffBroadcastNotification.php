<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Admin → all staff broadcast. Lands as a database notification with a link
 * into the Messages page, so every staff member sees it in the bell.
 */
class StaffBroadcastNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public string $authorName,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'broadcast',
            'title' => $this->title,
            'body' => $this->body,
            'author_name' => $this->authorName,
            'url' => route('messages.index'),
        ];
    }
}
