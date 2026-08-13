<?php

namespace App\Services\Sms;

/**
 * Outcome of a single SMS send attempt, as returned by a provider.
 */
class SmsResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $externalId = null,
        public readonly ?string $error = null,
    ) {}
}
