<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#07131f">

        @php($seo = $seo ?? null)

        <title inertia>{{ $seo['title'] ?? config('app.name', 'Laravel') }}</title>

        <!-- SEO — rendered server-side from per-page view data (public pages),
             with theme settings as the fallback for every other screen. -->
        <meta name="description" content="{{ $seo['description'] ?? $theme['meta_description'] ?? '' }}">
        <meta name="keywords" content="{{ $seo['keywords'] ?? $theme['meta_keywords'] ?? '' }}">
        @if ($seo)
            <link rel="canonical" href="{{ $seo['canonical'] }}">
            <meta property="og:type" content="{{ $seo['og']['type'] }}">
            <meta property="og:site_name" content="{{ $seo['og']['site_name'] }}">
            <meta property="og:title" content="{{ $seo['og']['title'] }}">
            <meta property="og:description" content="{{ $seo['og']['description'] }}">
            <meta property="og:url" content="{{ $seo['og']['url'] }}">
            <meta name="twitter:card" content="{{ $seo['og']['image'] ? 'summary_large_image' : 'summary' }}">
            <meta name="twitter:title" content="{{ $seo['og']['title'] }}">
            <meta name="twitter:description" content="{{ $seo['og']['description'] }}">
            @if ($seo['og']['image'])
                <meta property="og:image" content="{{ $seo['og']['image'] }}">
                <meta name="twitter:image" content="{{ $seo['og']['image'] }}">
            @endif
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=Readex+Pro:300,400,500,600,700&display=swap" rel="stylesheet" />
        <link href="https://fonts.bunny.net/css?family=instrument-serif:ital@1|barlow:400,500,600,700|noto-sans-arabic:400,500,600,700|amiri:400,700&display=swap" rel="stylesheet" />
        <link href="https://fonts.bunny.net/css?family=eb-garamond:400,500,600,700|crimson-text:400,600,700&display=swap" rel="stylesheet" />

        <!-- Theme (injected from site_settings) -->
        <style>
            :root {
                --color-primary: {{ $theme['primary_color'] ?? '#3b82f6' }};
                --color-secondary: {{ $theme['secondary_color'] ?? '#10b981' }};
                --color-accent: {{ $theme['accent_color'] ?? '#f59e0b' }};
                --font-primary: 'Readex Pro', system-ui, -apple-system, sans-serif;
                /* The workspace shell's brand accent (falls back to brass). */
                --school-accent: {{ $theme['accent_color'] ?? '#d4af7a' }};
            }
        </style>

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased" style="font-family: var(--font-primary);">
        @inertia
    </body>
</html>
