@php
    // Self-contained like the other error pages (see minimal.blade.php), in
    // the look of the public profiles. An address that matches no route skips
    // the middleware, so the theme choice is read from its cookie here.
    $theme = request()->cookie('appearance');
    $theme = in_array($theme, ['light', 'dark'], true) ? $theme : 'system';

    // The links of whoever's profile the visitor was on, as on that profile.
    $links = \App\Support\LostVisitor::links(request());

    // The same icons the profile uses: logos from one shared file, and Lucide
    // line icons, drawn inline, for the rest.
    $logos = rescue(fn () => json_decode((string) file_get_contents(resource_path('icons/social.json')), true), [], report: false) ?? [];
    $icons = [
        'website' => '<circle cx="12" cy="12" r="10"></circle><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path><path d="M2 12h20"></path>',
        'linkedin' => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"></path><rect width="4" height="12" x="2" y="9"></rect><circle cx="4" cy="4" r="2"></circle>',
        'instagram' => '<rect width="20" height="20" x="2" y="2" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"></line>',
        'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>',
        'youtube' => '<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"></path><path d="m10 15 5-3-5-3z"></path>',
        'github' => '<path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"></path><path d="M9 18c-4.51 2-5-2-7-2"></path>',
        'custom' => '<path d="M9 17H7A5 5 0 0 1 7 7h2"></path><path d="M15 7h2a5 5 0 1 1 0 10h-2"></path><line x1="8" x2="16" y1="12" y2="12"></line>',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ __('Not Found') }} · {{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <style>
            body {
                color-scheme: light;
                --page: #ebebeb;
                --sheet: #fafafa;
                --panel: #ffffff;
                --chip: #f2f2f2;
                --fg: #0a0a0a;
                --muted: #6b6b6b;
                --border: #e5e5e5;
                --ring: rgba(10, 10, 10, 0.1);
            }

            body[data-theme='dark'] {
                color-scheme: dark;
                --page: #050505;
                --sheet: #0d0d0d;
                --panel: #171717;
                --chip: #262626;
                --fg: #fafafa;
                --muted: #a3a3a3;
                --border: #262626;
                --ring: rgba(250, 250, 250, 0.12);
            }

            @media (prefers-color-scheme: dark) {
                body[data-theme='system'] {
                    color-scheme: dark;
                    --page: #050505;
                    --sheet: #0d0d0d;
                    --panel: #171717;
                    --chip: #262626;
                    --fg: #fafafa;
                    --muted: #a3a3a3;
                    --border: #262626;
                    --ring: rgba(250, 250, 250, 0.12);
                }
            }

            * { box-sizing: border-box; }

            body {
                margin: 0;
                min-height: 100svh;
                display: grid;
                place-items: center;
                padding: 12px;
                background: var(--page);
                color: var(--fg);
                font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
                -webkit-font-smoothing: antialiased;
            }

            .sheet {
                width: 100%;
                max-width: 448px;
                padding: 8px;
                border: 1px solid var(--border);
                border-radius: 20px;
                background: var(--sheet);
            }

            main { padding: 44px 20px 40px; text-align: center; }

            .face {
                display: block;
                width: 136px;
                height: 136px;
                margin: 0 auto;
                border-radius: 50%;
                box-shadow: 0 0 0 8px var(--ring);
            }

            h1 {
                margin: 30px 0 0;
                font-size: 28px;
                font-weight: 700;
                letter-spacing: -0.025em;
            }

            [lang='ar'] h1 { letter-spacing: normal; }

            main p {
                margin: 10px auto 0;
                max-width: 320px;
                color: var(--muted);
                font-size: 15px;
                line-height: 1.55;
            }

            .actions {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
                margin-top: 26px;
            }

            .button {
                display: inline-flex;
                align-items: center;
                height: 44px;
                padding: 0 18px;
                border: 1px solid var(--border);
                border-radius: 10px;
                background: transparent;
                color: var(--fg);
                font: inherit;
                font-size: 14px;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
                transition: background-color 0.15s ease, opacity 0.15s ease;
            }

            .button:hover { background: var(--chip); }

            .button.primary {
                border-color: var(--fg);
                background: var(--fg);
                color: var(--sheet);
            }

            .button.primary:hover { opacity: 0.88; }

            :is(a, button):focus-visible {
                outline: 3px solid var(--muted);
                outline-offset: 2px;
            }

            .panel {
                margin-top: 6px;
                padding: 16px 18px;
                border: 1px solid var(--border);
                border-radius: 14px;
                background: var(--panel);
            }

            .follow { display: flex; align-items: center; justify-content: space-between; gap: 12px; }

            .follow h2 {
                display: flex;
                align-items: center;
                gap: 8px;
                margin: 0;
                font-size: 16px;
                font-weight: 500;
                white-space: nowrap;
            }

            .follow h2::before {
                content: '';
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background: var(--muted);
                opacity: 0.5;
            }

            .follow nav { display: flex; gap: 5px; min-width: 0; overflow-x: auto; scrollbar-width: none; }

            .follow a {
                display: grid;
                place-items: center;
                flex-shrink: 0;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: var(--chip);
                color: var(--fg);
            }

            .follow a:focus-visible { outline-offset: -3px; }

            .follow a:hover { background: var(--fg); color: var(--sheet); }

            footer { color: var(--muted); font-size: 13px; text-align: center; }
            footer.panel { padding: 22px 18px; }
        </style>
    </head>
    <body data-theme="{{ $theme }}">
        <div class="sheet">
            <main>
                {{-- Someone wondering where the page went. --}}
                <svg class="face" viewBox="0 0 136 136" aria-hidden="true">
                    <defs><clipPath id="disc"><circle cx="68" cy="68" r="68" /></clipPath></defs>
                    <g clip-path="url(#disc)">
                        <rect width="136" height="136" fill="#d9d9d9" />
                        <path d="M24 140c2-24 20-33 44-33s42 9 44 33Z" fill="#2b2b2b" />
                        <path d="M56 92h24v18c0 8-24 8-24 0Z" fill="#dba27f" />
                        <circle cx="35" cy="70" r="7" fill="#e6b08d" />
                        <circle cx="101" cy="70" r="7" fill="#e6b08d" />
                        <path d="M37 60c0-22 13-34 31-34s31 12 31 34v12c0 20-14 32-31 32S37 92 37 72Z" fill="#f2c3a2" />
                        <path d="M33 64C28 34 44 16 70 16c25 0 39 18 33 48-3-9-7-15-12-19-13 6-33 7-46 1-6 4-10 10-12 18Z" fill="#191919" />
                        <path d="M45 57c4-4 10-5 15-2" stroke="#191919" stroke-width="3" stroke-linecap="round" fill="none" />
                        <path d="M77 50c5-4 11-3 15 1" stroke="#191919" stroke-width="3" stroke-linecap="round" fill="none" />
                        <g fill="none" stroke="#191919" stroke-width="2.500">
                            <circle cx="53" cy="70" r="11.500" fill="#fff" fill-opacity=".35" />
                            <circle cx="83" cy="70" r="11.500" fill="#fff" fill-opacity=".35" />
                            <path d="M64.500 69c2-2 5-2 7 0" />
                        </g>
                        <circle cx="56" cy="67" r="3.400" fill="#191919" />
                        <circle cx="86" cy="67" r="3.400" fill="#191919" />
                        <path d="M67 74c-2 4-2 7 2 7" stroke="#cf9270" stroke-width="2.500" stroke-linecap="round" fill="none" />
                        <path d="M62 91c5-3 10-3 14 0" stroke="#8d4b35" stroke-width="3" stroke-linecap="round" fill="none" />
                        <path d="M46 136c-6-10-7-20-2-27 3-4 8-5 12-7l18-5c5-1 7 5 2 7l-9 4c6 0 9 4 7 8 2 4 0 7-3 8 1 5-3 12-9 12Z" fill="#f2c3a2" stroke="#d99f7c" stroke-width="1.500" stroke-linejoin="round" />
                    </g>
                </svg>

                <h1>{{ __('Page not found.') }}</h1>
                <p>{{ __('The page you are looking for does not exist or has been moved.') }}</p>

                <div class="actions">
                    <button class="button" type="button" onclick="history.length > 1 ? history.back() : (location.href = '/')">{{ __('Go back') }}</button>
                    <a class="button primary" href="{{ url('/') }}">{{ __('Back to home') }}</a>
                </div>
            </main>

            @if ($links->isNotEmpty())
                <section class="panel follow">
                    <h2>{{ __('Follow me') }}</h2>
                    <nav aria-label="{{ __('Follow me') }}">
                        @foreach ($links as $link)
                            <a href="{{ $link->url }}" target="_blank" rel="noreferrer" aria-label="{{ $link->displayLabel() }}" title="{{ $link->displayLabel() }}">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    @isset($logos[$link->platform])
                                        <path fill="currentColor" stroke="none" d="{{ $logos[$link->platform] }}" />
                                    @else
                                        {!! $icons[$link->platform] ?? $icons['website'] !!}
                                    @endisset
                                </svg>
                            </a>
                        @endforeach
                    </nav>
                </section>
            @endif

            <footer class="panel">© {{ date('Y') }} {{ config('app.name') }}</footer>
        </div>
    </body>
</html>
