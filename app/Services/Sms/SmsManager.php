<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsProvider;
use InvalidArgumentException;

/**
 * Resolves the active SMS provider from config (see config/sms.php).
 *
 * Mirrors PaymentGatewayManager: providers are built by name through the
 * container so tests can bind a fake provider and exercise the whole
 * notification → channel → delivery-log pipeline offline.
 */
class SmsManager
{
    public static function make(?string $provider = null): SmsProvider
    {
        $provider ??= (string) config('sms.provider', 'log');

        return match ($provider) {
            'log' => app(LogSmsProvider::class),
            'unifonic' => app(UnifonicSmsProvider::class),
            'taqnyat' => app(TaqnyatSmsProvider::class),
            default => throw new InvalidArgumentException("Unknown SMS provider: {$provider}"),
        };
    }
}
