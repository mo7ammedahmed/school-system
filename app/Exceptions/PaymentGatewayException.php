<?php

namespace App\Exceptions;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Stripe\Exception\ApiErrorException;
use Throwable;

/**
 * A gateway failure that is safe to show to the payer.
 *
 * Gateways translate raw HTTP/network errors into this exception with a
 * human-readable reason (the raw exception detail stays in the log), and the
 * payment controllers flash that reason back to the user instead of a generic
 * "could not be started" message. 4xx responses are treated as credential
 * problems, connection errors as network problems, and 5xx as provider
 * outages — the three cases that matter for a person staring at a failed
 * payment attempt.
 */
class PaymentGatewayException extends RuntimeException
{
    /**
     * Build a message from an underlying failure. Never leaks the raw
     * exception text: it can contain URLs, keys or stack traces.
     */
    public static function fromFailure(string $provider, Throwable $e): self
    {
        if ($e instanceof ConnectionException) {
            return new self("Could not reach {$provider} — check the internet connection and try again.");
        }

        $status = match (true) {
            $e instanceof RequestException => $e->response->status(),
            $e instanceof ApiErrorException => $e->getHttpStatus(),
            default => null,
        };

        if ($status !== null && $status < 500) {
            return new self("{$provider} rejected the payment request (HTTP {$status}) — the API credentials in Gateway settings may be invalid.");
        }

        if ($status !== null) {
            return new self("{$provider} is temporarily unavailable (HTTP {$status}). Please try again shortly.");
        }

        return new self("{$provider} returned an unexpected response. Please try again.");
    }

    /**
     * The provider answered, but not with anything we can redirect to.
     */
    public static function unexpectedResponse(string $provider): self
    {
        return new self("{$provider} returned an unexpected response. Please try again.");
    }
}
