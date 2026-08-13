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
        // e2e / build-mode override: when VITE_HOT_FILE is set, the Vite
        // helper checks that path for a hot marker instead of public/hot.
        // scripts/e2e-server.mjs points it at a path that never exists, so a
        // stale public/hot left by an earlier `npm run dev` can never hijack
        // the tests' asset URLs (they then use the production build).
        $hotFile = env('VITE_HOT_FILE');

        if (is_string($hotFile) && $hotFile !== '') {
            Vite::useHotFile($hotFile);
        }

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
