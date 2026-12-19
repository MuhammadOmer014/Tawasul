@php
    // Every error page Laravel ships (404, 403, 500, …) extends this one, so
    // it is styled here once. Self-contained, with no Vite assets: a server
    // error may be the build itself being missing.
    $code = trim($__env->yieldContent('code'));

    $explanations = [
        '401' => __('You need to sign in to see this page.'),
        '402' => __('This needs an active plan.'),
        '403' => __('You do not have permission to see this page.'),
        '404' => __('The page you are looking for does not exist or has been moved.'),
        '419' => __('The page sat open too long. Reload it and try again.'),
        '429' => __('That was a lot of requests at once. Wait a moment and try again.'),
        '500' => __('Something went wrong on our side. Please try again in a moment.'),
        '503' => __('We are doing some maintenance. Please check back shortly.'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>@yield('title') · {{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <style>
            :root {
                color-scheme: light dark;
                --bg: #fafafa;
                --card: #ffffff;
                --fg: #0a0a0a;
                --muted: #737373;
                --border: #e5e5e5;
                --dot: rgba(10, 10, 10, 0.07);
            }

            @media (prefers-color-scheme: dark) {
                :root {
                    --bg: #0a0a0a;
                    --card: #141414;
                    --fg: #fafafa;
                    --muted: #a3a3a3;
                    --border: #262626;
                    --dot: rgba(250, 250, 250, 0.08);
                }
            }

            * { box-sizing: border-box; }

            body {
                margin: 0;
                min-height: 100svh;
                display: grid;
                place-items: center;
                padding: 24px;
                background: var(--bg);
                background-image: radial-gradient(var(--dot) 1px, transparent 1px);
                background-size: 22px 22px;
                color: var(--fg);
                font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
                -webkit-font-smoothing: antialiased;
            }

            main {
                width: 100%;
                max-width: 460px;
                padding: 40px 36px 36px;
                border: 1px solid var(--border);
                border-radius: 24px;
                background: var(--card);
                box-shadow: 0 24px 60px -30px rgba(0, 0, 0, 0.25);
                text-align: center;
            }

            .code {
                margin: 0;
                font-size: 76px;
                line-height: 1;
                font-weight: 700;
                letter-spacing: -0.05em;
                font-variant-numeric: tabular-nums;
            }

            h1 {
                margin: 18px 0 0;
                font-size: 22px;
                font-weight: 600;
                letter-spacing: -0.02em;
            }

            p.lead {
                margin: 10px auto 0;
                max-width: 340px;
                color: var(--muted);
                font-size: 15px;
                line-height: 1.55;
            }

            .actions {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
                margin-top: 28px;
            }

            .button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                height: 44px;
                padding: 0 20px;
                border-radius: 12px;
                border: 1px solid var(--border);
                background: transparent;
                color: var(--fg);
                font: inherit;
                font-size: 14px;
                font-weight: 500;
                text-decoration: none;
                cursor: pointer;
                transition: transform 0.15s ease, opacity 0.15s ease;
            }

            .button:hover { transform: translateY(-1px); }

            .button:focus-visible {
                outline: 3px solid color-mix(in srgb, var(--fg) 25%, transparent);
                outline-offset: 2px;
            }

            .button.primary {
                border-color: var(--fg);
                background: var(--fg);
                color: var(--bg);
            }

            footer {
                margin-top: 28px;
                color: var(--muted);
                font-size: 12px;
            }
        </style>
    </head>
    <body>
        <main>
            <p class="code">@yield('code')</p>
            <h1>@yield('message')</h1>

            @isset($explanations[$code])
                <p class="lead">{{ $explanations[$code] }}</p>
            @endisset

            <div class="actions">
                <a class="button primary" href="{{ url('/') }}">{{ __('Back to home') }}</a>
                @if ($code === '419')
                    <button class="button" type="button" onclick="location.reload()">{{ __('Reload page') }}</button>
                @else
                    <button class="button" type="button" onclick="history.length > 1 ? history.back() : (location.href = '/')">{{ __('Go back') }}</button>
                @endif
            </div>

            <footer>{{ config('app.name') }}</footer>
        </main>
    </body>
</html>
