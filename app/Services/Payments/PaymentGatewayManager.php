<?php

namespace App\Services\Payments;

use App\Models\Setting;
use InvalidArgumentException;

/**
 * Resolves gateways from site_settings.
 *
 * Since Moyasar and PayTabs coexist (cards via Moyasar, Apple Pay via
 * PayTabs), providers are no longer a single active choice: each gateway is
 * built by name and used for the payment method it supports. The legacy
 * `gateway_provider` setting is kept as the fallback for callers that do not
 * specify one (e.g. the offline/test-mode Pay Now flow).
 *
 * Keys are stored encrypted via Crypt and decrypted inside each gateway.
 */
class PaymentGatewayManager
{
    /**
     * Build a gateway by provider name, or the legacy active provider when no
     * name is given.
     *
     * Resolved through the container so tests can bind a fake gateway for the
     * Stripe class and exercise the full checkout → confirm lifecycle offline.
     */
    public static function make(?string $provider = null): PaymentGateway
    {
        $provider ??= (string) Setting::get('gateway_provider', 'manual');

        return match ($provider) {
            'stripe' => app(StripeGateway::class),
            'paytabs' => app(PayTabsGateway::class),
            'moyasar' => app(MoyasarGateway::class),
            'manual' => app(ManualGateway::class),
            default => throw new InvalidArgumentException("Unknown payment gateway: {$provider}"),
        };
    }

    /**
     * The gateway that should handle a given payment method, or null when
     * none of the eligible providers is configured.
     *
     * card     → Moyasar (hosted card page), falling back to PayTabs (its
     *             page accepts cards too), then Stripe.
     * applepay → PayTabs only — the one provider here with a pure
     *             server-side Apple Pay flow.
     */
    public static function forMethod(string $method): ?PaymentGateway
    {
        $candidates = match ($method) {
            'card' => ['moyasar', 'paytabs', 'stripe'],
            'applepay' => ['paytabs'],
            default => [],
        };

        foreach ($candidates as $provider) {
            $gateway = self::make($provider);

            if ($gateway->isConfigured()) {
                return $gateway;
            }
        }

        return null;
    }
}
