<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Non-theme defaults (payments, etc.). Kept out of Setting::DEFAULTS so
     * the public theme merge stays theme-only.
     */
    private const NON_THEME_DEFAULTS = [
        'gateway_provider' => 'manual', // manual = offline/test mode until Stripe keys are entered
    ];

    /**
     * Seed default site settings (only inserts missing keys).
     */
    public function run(): void
    {
        foreach (Setting::DEFAULTS as $key => $value) {
            if (Setting::get($key) === null) {
                Setting::set($key, $value);
            }
        }

        foreach (self::NON_THEME_DEFAULTS as $key => $value) {
            if (Setting::get($key) === null) {
                Setting::set($key, $value);
            }
        }
    }
}
