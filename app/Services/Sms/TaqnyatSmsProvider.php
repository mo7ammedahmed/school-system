<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsProvider;
use Illuminate\Support\Facades\Http;

/**
 * Taqnyat SMS gateway (https://www.taqnyat.sa) — a Saudi messaging provider.
 *
 * Uses the v1 messages endpoint with a bearer token. Best-effort by design:
 * any non-2xx response or rejected payload is returned as a failed
 * SmsResult so the delivery log can record it — never thrown.
 */
class TaqnyatSmsProvider implements SmsProvider
{
    public function provider(): string
    {
        return 'taqnyat';
    }

    public function isConfigured(): bool
    {
        return config('sms.taqnyat.token') !== '';
    }

    public function send(string $to, string $message): SmsResult
    {
        try {
            $response = Http::timeout((int) config('sms.timeout', 15))
                ->withToken((string) config('sms.taqnyat.token'))
                ->asJson()
                ->post((string) config('sms.taqnyat.endpoint'), [
                    'recipients' => [$to],
                    'body' => $message,
                    'sender' => (string) (config('sms.taqnyat.sender') ?: config('sms.from')),
                ]);

            if (! $response->successful()) {
                return new SmsResult(false, error: 'HTTP '.$response->status().': '.$this->snippet($response->body()));
            }

            $data = $response->json();
            $status = (string) ($data['status'] ?? '');
            $accepted = (bool) ($data['accepted'] ?? false);

            if (strtolower($status) === 'accepted' || $accepted) {
                return new SmsResult(true, externalId: isset($data['id']) ? (string) $data['id'] : null);
            }

            return new SmsResult(false, error: $this->snippet($response->body()));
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
