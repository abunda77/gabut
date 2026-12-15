<x-layouts::mobile title="Tambah rekening">
    <main class="m-screen m-screen--app">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$ new rekening</p>

        <header class="m-hero">
            <a class="m-back" href="{{ route('rekening.index') }}">
                <x-mobile.icon name="arrow-left" /> daftar
            </a>
            <h1 class="m-heading">Tambah rekening</h1>
        </header>

        @include('mobile.rekening._form', [
            'action' => route('mobile.rekening.store'),
            'method' => 'POST',
            'submitLabel' => 'Simpan rekening',
        ])

        <x-mobile.bottom-bar />
    </main>
</x-layouts::mobile>
