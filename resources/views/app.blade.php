@php
    // Screens behind sign-in, and the sign-in screens themselves, use the
    // monochrome design system (see app.css). Set
    // here so the first paint already has the right tokens; the sidebar
    // layout keeps it in step on client-side visits.
    $adminSurface = \Illuminate\Support\Str::startsWith($page['component'] ?? '', ['admin/', 'owner/', 'company/', 'settings/', 'dashboard', 'auth/', 'activation/', 'welcome']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction() }}" translate="no" @class(['dark' => ($appearance ?? 'system') == 'dark']) @if ($adminSurface) data-surface="admin" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- The app comes in its own languages (see Locales). A browser translating
             it rewrites text under React, which then crashes on the next update
             and leaves a blank page, so machine translation is turned off and
             the language menu is the way to switch. --}}
        <meta name="google" content="notranslate">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css.
             Kept in step with --canvas so nothing flashes a second colour before the
             stylesheet lands, and so overscroll shows the same wash as the page. --}}
        <style>
            html {
                background-color: oklch(0.985 0.003 268);
            }

            html.dark {
                background-color: oklch(0.175 0.005 268);
            }

            /* The admin's two colours: paper, and ink in dark mode. */
            html[data-surface='admin'] {
                background-color: oklch(0.985 0 0);
            }

            html.dark[data-surface='admin'] {
                background-color: oklch(0.145 0 0);
                color-scheme: dark;
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
