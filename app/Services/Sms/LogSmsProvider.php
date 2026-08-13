<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsProvider;
use Illuminate\Support\Facades\Log;

/**
 * Safe default SMS provider: logs the message and reports success without
 * touching the network. Used in development and tests until real gateway
 * credentials are configured.
 */
class LogSmsProvider implements SmsProvider
{
    public function provider(): string
    {
        return 'log';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function send(string $to, string $message): SmsResult
    {
        Log::info('SMS (log provider) would send', [
            'to' => $to,
            'message' => $message,
        ]);

        return new SmsResult(true, externalId: null);
    }
}
