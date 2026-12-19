{{--
    Shown in the Google sign-in popup once Google sends the user back. It
    reports the result to the Connectors page that opened it, then closes.
    Opened without a popup (the browser blocked it, so the whole tab went to
    Google), it carries on to Connectors, where the same message is flashed.
    A popup cut off from its opener reports through a BroadcastChannel and
    localStorage instead; if the browser will not let it close, the page stays
    with its message and a link back.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $result['ok'] ? __('Connected') : __('Not connected') }} · {{ config('app.name') }}</title>
        <style>
            :root { color-scheme: light dark; }
            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                font: 14px/1.5 ui-sans-serif, system-ui, sans-serif;
                background: Canvas;
                color: CanvasText;
            }
            main { max-width: 22rem; padding: 2rem; text-align: center; }
            h1 { margin: 0 0 .25rem; font-size: 1.125rem; }
            p { margin: 0; opacity: .7; }
            a { color: inherit; }
        </style>
    </head>
    <body>
        <main>
            <h1>{{ $result['message'] }}</h1>
            <p>{{ __('You can close this window.') }} <a href="{{ $fallback }}">{{ __('Back to Connectors') }}</a></p>
        </main>
        <script>
            (function () {
                var result = @json($result);
                var popup = @json($popup);
                var opener = window.opener;

                if (opener && !opener.closed) {
                    opener.postMessage(result, window.location.origin);
                    window.close();

                    return;
                }

                if (!popup) {
                    window.location.replace(@json($fallback));

                    return;
                }

                // A Google page with a strict opener policy can cut the popup
                // off from the tab that opened it. Both are on this site, so
                // tell it through the browser instead.
                try {
                    var channel = new BroadcastChannel('tawasul:google');
                    channel.postMessage(result);
                    channel.close();
                } catch (e) {
                    // Older browsers: a storage event reaches the other tab.
                    try {
                        localStorage.setItem('tawasul:google', JSON.stringify(Object.assign({ at: Date.now() }, result)));
                    } catch (e2) {}
                }

                window.close();
            })();
        </script>
    </body>
</html>
