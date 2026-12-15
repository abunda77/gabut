<x-layouts::mobile title="Offline">
    <main class="m-screen">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$ ping</p>

        <section class="m-hero">
            <p class="m-kicker">// koneksi terputus</p>

            <h1 class="m-heading">
                Kamu sedang<br />
                <span class="m-accent">offline</span>
            </h1>

            <p class="m-lede">
                Sinyal hilang. Halaman yang butuh data tidak bisa dibuka sampai koneksi kembali.
            </p>

            <p class="m-icon-wrap" aria-hidden="true">
                <x-mobile.icon name="wifi-off" />
            </p>

            <a class="m-btn m-btn--primary" href="{{ route('dashboard') }}">
                <span class="m-prompt">$</span> coba lagi
            </a>
        </section>
    </main>
</x-layouts::mobile>
