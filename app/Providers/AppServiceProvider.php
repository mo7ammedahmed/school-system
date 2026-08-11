<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Expose the theme settings to the root view and the Blade error
        // views so CSS custom properties (--color-primary, etc.) reflect
        // site_settings changes on every request, without a rebuild — and so
        // 404/403/500 pages carry the school's branding. Falls back to
        // defaults when the table does not exist yet (fresh checkout /
        // pre-migration).
        View::composer(['app', 'errors.*'], function ($view) {
            try {
                $theme = Setting::theme();
            } catch (\Throwable) {
                $theme = Setting::DEFAULTS;
            }

            $view->with('theme', $theme);
        });
    }
}
