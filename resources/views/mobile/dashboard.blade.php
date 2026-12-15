<x-layouts::mobile title="Dashboard">
    <main class="m-screen m-screen--app">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$ whoami</p>

        <header class="m-hero">
            <p class="m-meta">{{ now()->format('l, j F Y') }}</p>
            <h1 class="m-heading">{{ $greeting }}, <span class="m-accent">{{ $firstName }}</span></h1>
        </header>

        <section class="m-card m-readiness" aria-label="Kesiapan keamanan">
            <p class="m-meta">Cek keamanan</p>
            <p class="m-readiness-value">{{ $completed }} / {{ $total }}</p>
            <div class="m-segments" role="img" aria-label="{{ $completed }} dari {{ $total }} cek keamanan selesai">
                @foreach ($checks as $check)
                    <span @class(['m-segment', 'm-segment--on' => $check])></span>
                @endforeach
            </div>
            <p class="m-lede">
                @if ($pending === 0)
                    Semua sudah beres. Tidak ada yang menunggu.
                @else
                    {{ $pending }} hal masih layak dicek.
                @endif
            </p>
        </section>

        <section class="m-list" aria-labelledby="m-security-title">
            <h2 id="m-security-title" class="m-meta">// keamanan</h2>

            <a href="{{ route('security.edit') }}" class="m-row" data-check="email">
                <x-mobile.icon name="mail" />
                <span class="m-row-body">
                    <span class="m-row-title">Alamat email</span>
                    <span class="m-row-desc">{{ $user->email }}</span>
                </span>
                <span @class(['m-chip', 'm-chip--ok' => $checks['email'], 'm-chip--warn' => ! $checks['email']])>
                    {{ $checks['email'] ? 'terverifikasi' : 'belum' }}
                </span>
            </a>

            <a href="{{ route('security.edit') }}" class="m-row" data-check="two_factor">
                <x-mobile.icon name="shield" />
                <span class="m-row-body">
                    <span class="m-row-title">Autentikasi dua faktor</span>
                    <span class="m-row-desc">Kode sekali pakai dari aplikasi autentikator</span>
                </span>
                <span @class(['m-chip', 'm-chip--ok' => $checks['two_factor'], 'm-chip--warn' => ! $checks['two_factor']])>
                    {{ $checks['two_factor'] ? 'aktif' : 'nonaktif' }}
                </span>
            </a>

            <a href="{{ route('security.edit') }}" class="m-row" data-check="passkeys">
                <x-mobile.icon name="key" />
                <span class="m-row-body">
                    <span class="m-row-title">Passkey</span>
                    <span class="m-row-desc">
                        @if ($passkeyCount > 0)
                            Terakhir dipakai {{ $lastPasskeyUsed?->diffForHumans() ?? 'belum pernah' }}
                        @else
                            Masuk dengan Face ID, Touch ID, atau security key
                        @endif
                    </span>
                </span>
                <span @class(['m-chip', 'm-chip--ok' => $passkeyCount > 0, 'm-chip--warn' => $passkeyCount === 0])>
                    {{ $passkeyCount > 0 ? $passkeyCount.' terdaftar' : 'belum ada' }}
                </span>
            </a>
        </section>

        <nav class="m-quick" aria-label="Akses cepat">
            <a href="{{ route('profile.edit') }}" class="m-btn">
                <x-mobile.icon name="user" /> Profil
            </a>
            <a href="{{ route('appearance.edit') }}" class="m-btn">
                <x-mobile.icon name="laptop" /> Tampilan
            </a>
        </nav>

        <x-mobile.bottom-bar />
    </main>
</x-layouts::mobile>
