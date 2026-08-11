<?php

namespace App\Http\Controllers;

use App\Support\PublicSite;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    /**
     * Render the public welcome page (Securify-style hero).
     */
    public function __invoke(): Response
    {
        $props = PublicSite::props();
        $name = (string) $props['theme']['school_name'];

        return Inertia::render('Welcome', $props)
            ->withViewData(['seo' => PublicSite::seo($props['theme'], $props['assetUrls'], $name)]);
    }
}
