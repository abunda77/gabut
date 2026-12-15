<x-layouts::mobile title="Rekening">
    <main class="m-screen m-screen--app">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$ ls rekening/</p>

        <header class="m-hero">
            <p class="m-meta">Data nasabah</p>
            <h1 class="m-heading">Rekening</h1>
        </header>

        @if (session('status'))
            <p class="m-status" role="status">{{ session('status') }}</p>
        @endif

        <form method="GET" action="{{ route('rekening.index') }}" class="m-form" role="search">
            <div class="m-field">
                <label class="m-label" for="q">Cari nasabah, bank, atau nomor rekening</label>
                <div class="m-search-row">
                    <input
                        class="m-input"
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $q }}"
                        placeholder="cth. Budi / BCA / 1234"
                        autocomplete="off"
                    >
                    <button type="submit" class="m-btn m-btn--primary" aria-label="Cari">
                        <x-mobile.icon name="search" />
                    </button>
                </div>
            </div>
        </form>

        <a href="{{ route('mobile.rekening.create') }}" class="m-btn m-btn--primary">
            <x-mobile.icon name="plus" /> Tambah rekening
        </a>

        <section class="m-list" aria-label="Daftar rekening">
            @forelse ($rekenings as $item)
                <article class="m-card m-rekening-card">
                    <div class="m-row-head">
                        <h2 class="m-card-title">{{ $item->nama_nasabah }}</h2>
                        <span @class([
                            'm-chip',
                            'm-chip--ok' => $item->jenis_rekening === \App\Models\Rekening::JENIS_PERSONAL,
                            'm-chip--warn' => $item->jenis_rekening === \App\Models\Rekening::JENIS_PT,
                        ])>
                            {{ $item->jenis_rekening === \App\Models\Rekening::JENIS_PT ? 'PT' : 'Personal' }}
                        </span>
                    </div>
                    <p class="m-row-desc">{{ $item->bank }} · {{ $item->nomor_rekening }}</p>
                    <p class="m-meta">{{ $item->images_count }} gambar</p>
                    <div class="m-card-actions">
                        <a class="m-btn m-btn--sm" href="{{ route('mobile.rekening.show', $item) }}">detail</a>
                        <a class="m-btn m-btn--sm" href="{{ route('mobile.rekening.edit', $item) }}">
                            <x-mobile.icon name="pencil" /> ubah
                        </a>
                    </div>
                </article>
            @empty
                <p class="m-card-copy">Belum ada rekening yang cocok.</p>
            @endforelse
        </section>

        <nav class="m-pager" aria-label="Halaman daftar">
            @if ($rekenings->previousPageUrl())
                <a class="m-btn" href="{{ $rekenings->previousPageUrl() }}">‹ sebelumnya</a>
            @endif
            @if ($rekenings->nextPageUrl())
                <a class="m-btn" href="{{ $rekenings->nextPageUrl() }}">berikutnya ›</a>
            @endif
        </nav>

        <x-mobile.bottom-bar />
    </main>
</x-layouts::mobile>
