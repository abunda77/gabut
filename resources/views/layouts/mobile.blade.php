@props(['title' => null])
<!DOCTYPE html>
<html lang="id" class="dark" data-view="mobile">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
        <title>{{ filled($title) ? $title.' — GABUT' : 'GABUT' }}</title>
        <meta name="theme-color" content="#05070a" />
        <meta name="color-scheme" content="dark" />
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        @vite(['resources/css/mobile.css', 'resources/js/mobile.js'])
    </head>
    <body class="m-body">
        <button type="button" class="m-install" data-install-app hidden>
            pasang aplikasi
        </button>
        <div class="m-shell">
            {{ $slot }}
            <footer class="m-footer">
                <span class="m-meta">// GABUT — {{ now()->year }}</span>
                <a class="m-footer-link" href="{{ request()->url() }}?desktop=1">versi desktop</a>
            </footer>
        </div>
    </body>
</html>
