<?php

$skullFrames = [
    'open' => [
        '        ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄        ',
        '      ▄███████████████████▄      ',
        '     ███████████████████████     ',
        '    █████████████████████████    ',
        '    ██  ███  ██████  ███  ██    ',
        '    ██  ███  ██████  ███  ██    ',
        '     ██  ██   ████   ██  ██     ',
        '      ███   ██    ██   ███      ',
        '        ████  ██  ██  ████      ',
        '         ██  ████████  ██       ',
        '         ██   ██  ██   ██       ',
        '          ██  ██  ██  ██        ',
    ],
    'blink' => [
        '        ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄        ',
        '      ▄███████████████████▄      ',
        '     ███████████████████████     ',
        '    █████████████████████████    ',
        '    ██  ████████████████  ██    ',
        '    ██  ████████████████  ██    ',
        '     ██  ██   ████   ██  ██     ',
        '      ███   ██    ██   ███      ',
        '        ████  ██  ██  ████      ',
        '         ██  ████████  ██       ',
        '         ██   ██  ██   ██       ',
        '          ██  ██  ██  ██        ',
    ],
];

$promptLines = [
    ['whoami', 'gabut · tim kecil, rasa besar'],
    ['status', 'menerima proyek pilihan'],
    ['akses', 'terbatas — undangan saja'],
];
?>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>GABUT — {{ __('tim kecil, rasa besar') }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @fluxAppearance
    </head>
    <body class="term-body">
        <div class="term-noise" aria-hidden="true"></div>
        <div class="term-scanlines" aria-hidden="true"></div>
        <div class="term-vignette" aria-hidden="true"></div>

        <main class="term-shell term-shell--wide">
            <div class="term-screen">
                <div class="term-chrome" aria-hidden="true">
                    <span class="term-dot term-dot--rose"></span>
                    <span class="term-dot term-dot--amber"></span>
                    <span class="term-dot term-dot--cyan"></span>
                    <span class="term-title">root@gabut:~</span>
                    <span class="term-badge">v1.0</span>
                </div>

                <div class="land">
                    <div class="land-hero">
                        <p class="term-kicker">// selamat datang di terminal</p>

                        <h1 class="land-title" aria-label="GABUT">
                            <span class="land-title-letter">G</span>
                            <span class="land-title-letter">A</span>
                            <span class="land-title-letter">B</span>
                            <span class="land-title-letter">U</span>
                            <span class="land-title-letter">T</span>
                            <span class="term-caret land-title-caret" aria-hidden="true">_</span>
                        </h1>

                        <p class="land-lede">
                            Tim kecil yang mengerjakan hal-hal serius dengan cara yang santai.
                            Ringan di permukaan, rapi di balik layar.
                        </p>

                        <div class="land-actions">
                            @auth
                                <a href="{{ route('dashboard') }}" class="term-submit land-action">
                                    <span class="term-prompt">$</span>
                                    buka dashboard
                                    <span class="term-caret" aria-hidden="true">_</span>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="term-submit land-action">
                                    <span class="term-prompt">$</span>
                                    masuk ke sistem
                                    <span class="term-caret" aria-hidden="true">_</span>
                                </a>
                            @endauth

                            <a href="#manifesto" class="land-action land-action--ghost">
                                baca selengkapnya
                            </a>
                        </div>
                    </div>

                    <div class="land-visual">
                        <div class="term-skull land-skull" role="img" aria-label="Tengkorak ASCII">
                            <pre class="term-skull-face term-skull-face--open">@foreach ($skullFrames['open'] as $line){{ $line }}
@endforeach</pre>
                            <pre class="term-skull-face term-skull-face--blink">@foreach ($skullFrames['blink'] as $line){{ $line }}
@endforeach</pre>
                        </div>

                        <p class="term-status">
                            <span class="term-status-dot"></span>
                            sistem aktif
                            <span class="term-status-sep">·</span>
                            {{ now()->format('H:i') }} WIB
                        </p>
                    </div>
                </div>

                <section class="land-log" aria-label="Ringkasan tim">
                    @foreach ($promptLines as [$command, $output])
                        <p class="land-log-line">
                            <span class="land-log-prompt">gabut@localhost:~$</span>
                            <span class="land-log-command">{{ $command }}</span>
                            <span class="land-log-output">{{ $output }}</span>
                        </p>
                    @endforeach
                </section>

                <section class="land-values" id="manifesto" aria-labelledby="land-values-title">
                    <h2 id="land-values-title" class="dash-meta mb-4">// manifesto</h2>

                    <div class="land-values-grid">
                        <article class="land-value">
                            <p class="term-prompt">01</p>
                            <h3 class="land-value-title">Santai, bukan sembrono</h3>
                            <p class="land-value-copy">
                                Kami tidak buru-buru. Setiap keputusan diuji sebelum menyentuh produksi.
                            </p>
                        </article>

                        <article class="land-value">
                            <p class="term-prompt">02</p>
                            <h3 class="land-value-title">Rapi di balik layar</h3>
                            <p class="land-value-copy">
                                Kode yang mudah dibaca hari ini adalah kemudahan yang dirasakan besok.
                            </p>
                        </article>

                        <article class="land-value">
                            <p class="term-prompt">03</p>
                            <h3 class="land-value-title">Tumbuh bersama</h3>
                            <p class="land-value-copy">
                                Tim kecil bergerak cepat karena semua orang tahu apa yang sedang dikerjakan.
                            </p>
                        </article>
                    </div>
                </section>

                <p class="term-foot">
                    <span class="term-muted">//</span>
                    GABUT — {{ now()->year }} · dibangun dengan Laravel &amp; Livewire
                </p>
            </div>
        </main>

        <div class="term-flicker" aria-hidden="true"></div>
    </body>
</html>
