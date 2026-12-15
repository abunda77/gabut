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
@endphp

<x-layouts::mobile title="Masuk">
    <main class="m-screen">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$</p>

        <section class="m-hero">
            <p class="m-kicker">// autentikasi diperlukan</p>

            <h1 class="m-heading">
                Selamat datang<br />
                <span class="m-accent">kembali</span>
            </h1>

            <p class="m-lede">
                Masukkan kredensial untuk membuka sesi. Semua percobaan masuk dicatat.
            </p>

            <pre class="m-skull" role="img" aria-label="Tengkorak ASCII">@foreach ($skull as $line){{ $line }}
@endforeach</pre>
        </section>

        @if (session('status'))
            <p class="m-status" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="m-form">
            @csrf

            @if ($errors->any())
                <p class="m-alert" role="alert">Kredensial tidak cocok. Coba lagi.</p>
            @endif

            <div class="m-field">
                <label class="m-label" for="email">Email</label>
                <input
                    class="m-input"
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    inputmode="email"
                    placeholder="email@example.com"
                >
                @error('email')
                    <p class="m-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="m-field">
                <label class="m-label" for="password">Kata sandi</label>
                <input
                    class="m-input"
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                >
                @error('password')
                    <p class="m-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="m-check" for="remember">
                <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                <span>Ingat perangkat ini</span>
            </label>

            <button type="submit" class="m-btn m-btn--primary" data-test="mobile-login-button">
                <span class="m-prompt">$</span> masuk
            </button>
        </form>

        @if (Route::has('password.request'))
            <p class="m-center">
                <a class="m-footer-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
            </p>
        @endif
    </main>
</x-layouts::mobile>
