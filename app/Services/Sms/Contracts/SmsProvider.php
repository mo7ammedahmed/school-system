<?php

namespace App\Services\Sms\Contracts;

use App\Services\Sms\SmsResult;

/**
 * Contract every SMS delivery provider must satisfy.
 *
 * Implementations: LogSmsProvider (safe default — logs and records the
 * delivery, never touches the network), UnifonicSmsProvider and
 * TaqnyatSmsProvider (live Saudi gateways). A new provider is added by
 * writing a class here and resolving it from SmsManager.
 */
interface SmsProvider
{
    /**
     * Machine name of the provider (e.g. "log", "unifonic", "taqnyat").
     */
    public function provider(): string;

    /**
     * Whether the provider is ready to send real messages (credentials set).
     */
    public function isConfigured(): bool;

    /**
     * Send one message. Implementations must not throw for a failed send —
     * return a failed SmsResult so the delivery can be logged and retried.
     */
    public function send(string $to, string $message): SmsResult;
}
