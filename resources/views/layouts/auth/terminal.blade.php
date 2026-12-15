<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => $title ?? null])
    </head>
    <body class="term-body">
        <div class="term-noise" aria-hidden="true"></div>
        <div class="term-scanlines" aria-hidden="true"></div>
        <div class="term-vignette" aria-hidden="true"></div>

        <main class="term-shell">
            {{ $slot }}
        </main>

        <div class="term-flicker" aria-hidden="true"></div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
