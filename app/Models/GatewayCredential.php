<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A saved credential set for a payment provider (Stripe / PayTabs / Moyasar).
 *
 * The whole payload is encrypted at rest via the `encrypted:array` cast — one
 * opaque column per set holding whatever keys that provider needs (secret key,
 * publishable key, profile ID, server key, region, webhook secret). Exactly
 * one set per provider is active at a time; the gateways read their keys from
 * the active set, falling back to the legacy site_settings rows.
 */
class GatewayCredential extends Model
{
    protected $fillable = ['provider', 'label', 'credentials', 'is_active'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'credentials' => 'encrypted:array',
        'is_active' => 'boolean',
    ];

    /**
     * The active credential set for a provider, if any.
     */
    public static function activeFor(string $provider): ?self
    {
        return static::query()
            ->where('provider', $provider)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Make this set the active one for its provider — every other set for the
     * same provider is deactivated, so exactly one can be active at a time.
     */
    public function activate(): void
    {
        static::query()
            ->where('provider', $this->provider)
            ->where('id', '!=', $this->id)
            ->update(['is_active' => false]);

        $this->update(['is_active' => true]);
    }
}
