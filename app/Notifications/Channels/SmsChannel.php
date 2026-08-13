<?php

namespace App\Notifications\Channels;

use App\Models\SmsDelivery;
use App\Services\Sms\SmsManager;
use Illuminate\Notifications\Notification;

/**
 * SMS notification channel.
 *
 * Reads the recipient's phone via routeNotificationFor('sms') and delivers
 * through the configured provider (SmsManager), recording every attempt in
 * the sms_deliveries delivery log. Notifiables without a phone number are
 * skipped silently — the bell notification still lands.
 */
class SmsChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $phone = $notifiable->routeNotificationFor('sms', $notification);

        if (! $phone) {
            return;
        }

        $message = $notification->toSms($notifiable);
        $provider = SmsManager::make();
        $result = $provider->send($phone, $message);

        SmsDelivery::create([
            'notifiable_type' => $notifiable->getMorphClass(),
            'notifiable_id' => $notifiable->getKey(),
            'phone' => $phone,
            'provider' => $provider->provider(),
            'message' => mb_substr($message, 0, 500),
            'status' => $result->success ? SmsDelivery::STATUS_DELIVERED : SmsDelivery::STATUS_FAILED,
            'external_id' => $result->externalId,
            'error' => $result->error,
        ]);
    }
}
