@php
    $skull = [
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
    ];

    $values = [
        ['01', 'Santai, bukan sembrono', 'Kami tidak buru-buru. Setiap keputusan diuji sebelum menyentuh produksi.'],
        ['02', 'Rapi di balik layar', 'Kode yang mudah dibaca hari ini adalah kemudahan yang dirasakan besok.'],
        ['03', 'Tumbuh bersama', 'Tim kecil bergerak cepat karena semua orang tahu apa yang sedang dikerjakan.'],
    ];
@endphp

<x-layouts::mobile>
    <main class="m-screen">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$</p>

        <section class="m-hero">
            <p class="m-kicker">// selamat datang di terminal</p>

            <h1 class="m-title" aria-label="GABUT">
                GABUT<span class="m-caret" aria-hidden="true">_</span>
            </h1>

            <p class="m-lede">
                Tim kecil yang mengerjakan hal-hal serius dengan cara yang santai.
                Ringan di permukaan, rapi di balik layar.
            </p>

            <div class="m-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="m-btn m-btn--primary">
                        <span class="m-prompt">$</span> buka dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="m-btn m-btn--primary">
                        <span class="m-prompt">$</span> masuk ke sistem
                    </a>
                @endauth
                <a href="#manifesto" class="m-btn m-btn--ghost">baca selengkapnya</a>
            </div>

            <pre class="m-skull" role="img" aria-label="Tengkorak ASCII">@foreach ($skull as $line){{ $line }}
@endforeach</pre>
        </section>

        <section class="m-values" id="manifesto" aria-labelledby="m-values-title">
            <h2 id="m-values-title" class="m-meta">// manifesto</h2>

            @foreach ($values as [$number, $title, $copy])
                <article class="m-card">
                    <p class="m-prompt">{{ $number }}</p>
                    <h3 class="m-card-title">{{ $title }}</h3>
                    <p class="m-card-copy">{{ $copy }}</p>
                </article>
            @endforeach
        </section>
    </main>
</x-layouts::mobile>
