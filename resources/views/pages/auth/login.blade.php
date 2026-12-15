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
?>
<x-layouts::auth.terminal :title="__('Masuk')">
    <div class="term-screen">
        <div class="term-chrome" aria-hidden="true">
            <span class="term-dot term-dot--rose"></span>
            <span class="term-dot term-dot--amber"></span>
            <span class="term-dot term-dot--cyan"></span>
            <span class="term-title">root@{{ config('app.name', 'laravel') }}:~</span>
            <span class="term-badge">aes-256</span>
        </div>

        <div class="term-body-panel">
            <div class="term-identity">
                <p class="term-kicker">// autentikasi diperlukan</p>

                <h1 class="term-heading">
                    Selamat datang<br />
                    <span class="term-heading-soft term-heading-accent">kembali</span>
                </h1>

                <p class="term-copy">
                    Masukkan kredensial untuk membuka sesi. Semua percobaan masuk dicatat.
                </p>

                <div class="term-skull" role="img" aria-label="Tengkorak ASCII">
                    <pre class="term-skull-face term-skull-face--open" data-frame="open">@foreach ($skullFrames['open'] as $line){{ $line }}
@endforeach</pre>
                    <pre class="term-skull-face term-skull-face--blink" data-frame="blink">@foreach ($skullFrames['blink'] as $line){{ $line }}
@endforeach</pre>
                </div>

                <p class="term-status">
                    <span class="term-status-dot"></span>
                    koneksi terenkripsi
                    <span class="term-status-sep">·</span>
                    {{ now()->format('H:i') }} WIB
                </p>
            </div>

            <div class="term-form-panel">
                <x-auth-session-status class="text-center" :status="session('status')" />

                <x-passkey-verify
                    label="Masuk dengan passkey"
                    loading-label="Mengautentikasi..."
                    separator="atau lanjutkan dengan email"
                />

                <form method="POST" action="{{ route('login.store') }}" class="term-form">
                    @csrf

                    <flux:input
                        name="email"
                        label="Email"
                        :value="old('email')"
                        type="email"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="email@example.com"
                    />

                    <div class="term-field">
                        <flux:input
                            name="password"
                            label="Kata sandi"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            viewable
                        />

                        @if (Route::has('password.request'))
                            <flux:link class="term-forgot" :href="route('password.request')" wire:navigate>
                                Lupa kata sandi?
                            </flux:link>
                        @endif
                    </div>

                    <flux:checkbox name="remember" label="Ingat perangkat ini" :checked="old('remember')" />

                    <flux:button variant="primary" type="submit" class="term-submit" data-test="login-button">
                        <span class="term-prompt">$</span>
                        masuk
                        <span class="term-caret" aria-hidden="true">_</span>
                    </flux:button>
                </form>
            </div>
        </div>

        <p class="term-foot">
            <span class="term-muted">//</span>
            {{ config('app.name', 'laravel') }} — akses terbatas untuk pengguna terdaftar
        </p>
    </div>
</x-layouts::auth.terminal>
