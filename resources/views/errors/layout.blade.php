<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', 'Error') · {{ $theme['school_name'] ?? config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=Manrope:400,500,600,700,800|IBM+Plex+Sans+Arabic:400,500,600,700&display=swap" rel="stylesheet">

        <style>
            :root {
                --primary: {{ $theme['primary_color'] ?? '#3b82f6' }};
                --accent: {{ $theme['accent_color'] ?? '#d9b463' }};
            }

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                min-height: 100vh;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 6rem 1.5rem 3rem;
                background: #050505;
                color: #f5f5f4;
                font-family: 'Manrope', 'IBM Plex Sans Arabic', system-ui, -apple-system, sans-serif;
                text-align: center;
                overflow-x: hidden;
                background-image:
                    radial-gradient(900px 480px at 12% -8%, color-mix(in srgb, var(--primary) 20%, transparent), transparent 60%),
                    radial-gradient(720px 420px at 92% 0%, color-mix(in srgb, var(--accent) 13%, transparent), transparent 55%),
                    radial-gradient(1000px 640px at 50% 115%, rgba(255, 255, 255, 0.04), transparent 60%);
            }

            /* --- Brand --- */
            .brand {
                position: fixed;
                inset-inline-start: 1.25rem;
                top: 1.25rem;
                display: inline-flex;
                align-items: center;
                gap: 0.65rem;
                text-decoration: none;
                color: #fff;
                z-index: 10;
                animation: rise 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
            }

            .monogram {
                display: grid;
                place-items: center;
                width: 2.5rem;
                height: 2.5rem;
                border-radius: 9999px;
                background: color-mix(in srgb, var(--primary) 88%, #000);
                color: #000;
                font-weight: 700;
                font-size: 1.05rem;
                box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.12), 0 8px 24px -8px color-mix(in srgb, var(--primary) 55%, transparent);
            }

            .brand-name {
                font-size: 0.95rem;
                font-weight: 600;
                letter-spacing: -0.01em;
            }

            /* --- Content --- */
            .stage {
                opacity: 0;
                animation: rise 0.9s cubic-bezier(0.16, 1, 0.3, 1) 0.08s forwards;
            }

            .code {
                font-size: clamp(6rem, 26vw, 15rem);
                font-weight: 700;
                line-height: 0.9;
                letter-spacing: -0.05em;
                background: linear-gradient(
                    180deg,
                    #ffffff 0%,
                    color-mix(in srgb, var(--primary) 60%, #ffffff) 100%
                );
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
                filter: drop-shadow(0 18px 40px color-mix(in srgb, var(--primary) 28%, transparent));
            }

            h1 {
                margin-top: 1.5rem;
                font-size: clamp(1.4rem, 3.4vw, 2.1rem);
                font-weight: 600;
                letter-spacing: -0.02em;
            }

            .message {
                margin-top: 0.75rem;
                max-width: 34rem;
                color: rgba(255, 255, 255, 0.66);
                font-size: 1rem;
                line-height: 1.7;
            }

            .hint {
                margin-top: 0.6rem;
                max-width: 34rem;
                color: rgba(255, 255, 255, 0.42);
                font-size: 0.875rem;
                line-height: 1.6;
            }

            .actions {
                margin-top: 2.25rem;
                display: flex;
                flex-wrap: wrap;
                gap: 0.75rem;
                justify-content: center;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                padding: 0.8rem 1.6rem;
                border-radius: 9999px;
                font-size: 0.9rem;
                font-weight: 600;
                font-family: inherit;
                text-decoration: none;
                transition: transform 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
            }

            .btn:hover {
                transform: translateY(-1px);
            }

            .btn-primary {
                background: #fff;
                color: #000;
            }

            .btn-primary:hover {
                background: #e7e5e4;
            }

            .btn-ghost {
                background: rgba(255, 255, 255, 0.06);
                color: #fff;
                border: 1px solid rgba(255, 255, 255, 0.14);
            }

            .btn-ghost:hover {
                background: rgba(255, 255, 255, 0.12);
                border-color: rgba(255, 255, 255, 0.24);
            }

            .foot {
                position: fixed;
                inset-inline: 0;
                bottom: 1.25rem;
                color: rgba(255, 255, 255, 0.32);
                font-size: 0.78rem;
                animation: rise 0.6s cubic-bezier(0.16, 1, 0.3, 1) 0.25s both;
            }

            @keyframes rise {
                from {
                    opacity: 0;
                    transform: translateY(22px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .brand,
                .stage,
                .foot {
                    opacity: 1;
                    animation: none;
                }
            }
        </style>
    </head>
    <body>
        <a class="brand" href="/" aria-label="Back to the school website">
            <span class="monogram">{{ mb_substr((trim((string) ($theme['school_name'] ?? '')) ?: 'S'), 0, 1) }}</span>
            <span class="brand-name">{{ $theme['school_name'] ?? config('app.name') }}</span>
        </a>

        <main class="stage">
            <div class="code">@yield('code')</div>
            <h1>@yield('title')</h1>
            <p class="message">@yield('message')</p>
            @hasSection('hint')
                <p class="hint">@yield('hint')</p>
            @endif

            <div class="actions">
                <a class="btn btn-primary" href="@yield('primary-url', '/')">
                    @yield('primary-label', 'Back to home')
                </a>
                @hasSection('secondary-url')
                    <a class="btn btn-ghost" href="@yield('secondary-url')">
                        @yield('secondary-label', 'Continue')
                    </a>
                @endif
                @if (! empty(trim((string) ($theme['school_email'] ?? ''))))
                    <a class="btn btn-ghost" href="mailto:{{ trim($theme['school_email']) }}">
                        Contact support
                    </a>
                @endif
            </div>
        </main>

        <p class="foot">
            © {{ date('Y') }} {{ $theme['school_name'] ?? config('app.name') }} · {{ $theme['school_tagline'] ?? 'Shaping tomorrow, today' }}
        </p>
    </body>
</html>
