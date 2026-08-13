<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsProvider;
use Illuminate\Support\Facades\Http;

/**
 * Unifonic REST SMS gateway (https://www.unifonic.com).
 *
 * Uses the v2 Messages endpoint with basic auth over the application SID.
 * Best-effort by design: any non-2xx response, empty reply or missing
 * success marker is returned as a failed SmsResult so the delivery log can
 * record it — never thrown.
 */
class UnifonicSmsProvider implements SmsProvider
{
    public function provider(): string
    {
        return 'unifonic';
    }

    public function isConfigured(): bool
    {
        return config('sms.unifonic.app_sid') !== '';
    }

    public function send(string $to, string $message): SmsResult
    {
        try {
            $response = Http::timeout((int) config('sms.timeout', 15))
                ->withBasicAuth((string) config('sms.unifonic.app_sid'), '')
                ->asJson()
                ->post((string) config('sms.unifonic.endpoint'), [
                    'SenderID' => (string) (config('sms.unifonic.sender') ?: config('sms.from')),
                    'Recipient' => $to,
                    'Body' => $message,
                ]);

            if (! $response->successful()) {
                return new SmsResult(false, error: 'HTTP '.$response->status().': '.$this->snippet($response->body()));
            }

            $data = $response->json();
            $success = (bool) ($data['success'] ?? false);
            $id = isset($data['messageID']) ? (string) $data['messageID'] : null;

            return $success
                ? new SmsResult(true, externalId: $id)
                : new SmsResult(false, externalId: $id, error: $this->snippet($response->body()));
        } catch (\Throwable $e) {
            return new SmsResult(false, error: $e->getMessage());
        }
    }

    private function snippet(string $body): string
    {
        $body = trim($body);

        return mb_substr($body, 0, 200);
    }
}
