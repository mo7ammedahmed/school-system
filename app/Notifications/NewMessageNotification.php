<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Delivered to the recipient whenever a staff member sends them a message.
 * Stored in the database channel only — the bell and the Messages page read
 * it; no email is sent for chat (that would be noise).
 */
class NewMessageNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Conversation $conversation,
        public User $sender,
        public string $preview,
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
            'type' => 'message',
            'conversation_id' => $this->conversation->id,
            'sender_name' => $this->sender->name,
            'preview' => $this->preview,
            'url' => route('messages.index', ['with' => $this->conversation->id]),
        ];
    }
}
