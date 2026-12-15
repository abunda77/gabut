<?php

$eyeFrames = [
    'open' => [
        '        ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄        ',
        '     ▄████████████████████████████████████████▄     ',
        '   ▄██████████████████████████████████████████████▄   ',
        '  ██████████████  ████████████████  ██████████████  ',
        '  ████████████  ██  ██████████████  ██  ████████████  ',
        '  ██████████  ██  ██  ████████████  ██  ██  ██████████  ',
        '  ████████████  ██  ██████████████  ██  ████████████  ',
        '  ██████████████  ████████████████  ██████████████  ',
        '   ▄██████████████████████████████████████████████▄   ',
        '     ▄████████████████████████████████████████▄     ',
        '        ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀        ',
    ],
    'blink' => [
        '        ▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄▄        ',
        '     ▄████████████████████████████████████████▄     ',
        '   ▄██████████████████████████████████████████████▄   ',
        '  ████████████████████████████████████████████████  ',
        '  ████████████████████████████████████████████████  ',
        '  ████████████████████████████████████████████████  ',
        '  ████████████████████████████████████████████████  ',
        '  ████████████████████████████████████████████████  ',
        '   ▄██████████████████████████████████████████████▄   ',
        '     ▄████████████████████████████████████████▄     ',
        '        ▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀▀        ',
    ],
];
?>
<x-layouts::auth.terminal :title="__('Lupa kata sandi')">
    <div class="term-screen">
        <div class="term-chrome" aria-hidden="true">
            <span class="term-dot term-dot--rose"></span>
            <span class="term-dot term-dot--amber"></span>
            <span class="term-dot term-dot--cyan"></span>
            <span class="term-title">root@{{ config('app.name', 'laravel') }}:~</span>
            <span class="term-badge">reset</span>
        </div>

        <div class="term-body-panel">
            <div class="term-identity">
                <p class="term-kicker">// pemulihan akses</p>

                <h1 class="term-heading">
                    Lupa kata<br />
                    <span class="term-heading-soft term-heading-accent">sandi?</span>
                </h1>

                <p class="term-copy">
                    Masukkan email yang terdaftar. Kami kirim tautan untuk membuat sesi baru.
                </p>

                <div class="term-skull" role="img" aria-label="Mata ASCII">
                    <pre class="term-skull-face term-skull-face--open">@foreach ($eyeFrames['open'] as $line){{ $line }}
@endforeach</pre>
                    <pre class="term-skull-face term-skull-face--blink">@foreach ($eyeFrames['blink'] as $line){{ $line }}
@endforeach</pre>
                </div>

                <p class="term-status">
                    <span class="term-status-dot"></span>
                    tautan berlaku 60 menit
                    <span class="term-status-sep">·</span>
                    {{ now()->format('H:i') }} WIB
                </p>
            </div>

            <div class="term-form-panel">
                <x-auth-session-status class="text-center" :status="session('status')" />

                <form method="POST" action="{{ route('password.email') }}" class="term-form">
                    @csrf

                    <flux:input
                        name="email"
                        label="Email"
                        type="email"
                        required
                        autofocus
                        placeholder="email@example.com"
                    />

                    <flux:button variant="primary" type="submit" class="term-submit" data-test="email-password-reset-link-button">
                        <span class="term-prompt">$</span>
                        kirim tautan
                        <span class="term-caret" aria-hidden="true">_</span>
                    </flux:button>
                </form>

                <p class="term-back">
                    <span class="term-muted">//</span>
                    <span>ingat kata sandi?</span>
                    <flux:link :href="route('login')" wire:navigate>kembali ke beranda</flux:link>
                </p>
            </div>
        </div>

        <p class="term-foot">
            <span class="term-muted">//</span>
            {{ config('app.name', 'laravel') }} — pemulihan akses untuk pengguna terdaftar
        </p>
    </div>
</x-layouts::auth.terminal>
