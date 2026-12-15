<x-layouts::mobile title="Ubah rekening">
    <main class="m-screen m-screen--app">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$ edit rekening/{{ $rekening->id }}</p>

        <header class="m-hero">
            <a class="m-back" href="{{ route('mobile.rekening.show', $rekening) }}">
                <x-mobile.icon name="arrow-left" /> detail
            </a>
            <h1 class="m-heading">Ubah {{ $rekening->nama_nasabah }}</h1>
        </header>

        @if ($rekening->images->isNotEmpty())
            <section class="m-list" aria-label="Gambar tersimpan">
                <h2 class="m-meta">// gambar tersimpan</h2>

                @foreach ($rekening->images as $image)
                    <div class="m-stored-image">
                        <img
                            class="m-gallery-img"
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}"
                            alt="Gambar {{ $rekening->nama_nasabah }}"
                            loading="lazy"
                        >
                        <form
                            method="POST"
                            action="{{ route('mobile.rekening.images.destroy', [$rekening, $image]) }}"
                            data-confirm="Hapus gambar ini?"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="m-btn m-btn--sm">
                                <x-mobile.icon name="trash" /> hapus gambar
                            </button>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        @include('mobile.rekening._form', [
            'action' => route('mobile.rekening.update', $rekening),
            'method' => 'PUT',
            'submitLabel' => 'Simpan perubahan',
        ])

        <form
            method="POST"
            action="{{ route('mobile.rekening.destroy', $rekening) }}"
            data-confirm="Hapus rekening ini beserta gambarnya?"
        >
            @csrf
            @method('DELETE')
            <button type="submit" class="m-btn m-btn--danger">
                <x-mobile.icon name="trash" /> hapus rekening
            </button>
        </form>

        <x-mobile.bottom-bar />
    </main>
</x-layouts::mobile>
