@php
    $rows = [
        ['Jenis', $rekening->jenis_rekening === \App\Models\Rekening::JENIS_PT ? 'PT' : 'Personal'],
        ['Bank', $rekening->bank],
        ['Cabang bank', $rekening->cabang_bank],
        ['Nama nasabah', $rekening->nama_nasabah],
        ['Sub-agent', $rekening->sub_agent],
        ['Nomor handphone', $rekening->nomor_handphone],
        ['Nomor rekening', $rekening->nomor_rekening],
        ['No. grup', $rekening->no_grup],
        ['Nomor kartu ATM', $rekening->nomor_kartu_atm],
        ['Valid thru', $rekening->valid_thru],
        ['Jenis kartu ATM', $rekening->jenis_kartu_atm],
        ['Alamat email', $rekening->alamat_email],
        ['Username m-banking', $rekening->username_mbanking],
        ['Ibu kandung', $rekening->ibu_kandung],
    ];
@endphp

<x-layouts::mobile title="Detail rekening">
    <main class="m-screen m-screen--app">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$ cat rekening/{{ $rekening->id }}</p>

        <header class="m-hero">
            <a class="m-back" href="{{ route('rekening.index') }}">
                <x-mobile.icon name="arrow-left" /> daftar
            </a>
            <h1 class="m-heading">{{ $rekening->nama_nasabah }}</h1>
            <p class="m-meta">{{ $rekening->bank }} · {{ $rekening->nomor_rekening }}</p>
        </header>

        @if (session('status'))
            <p class="m-status" role="status">{{ session('status') }}</p>
        @endif

        <section class="m-card" aria-label="Data rekening">
            <dl class="m-dl">
                @foreach ($rows as [$label, $value])
                    <div class="m-dl-row">
                        <dt class="m-label">{{ $label }}</dt>
                        <dd class="m-dl-value">{{ filled($value) ? $value : '—' }}</dd>
                    </div>
                @endforeach

                <div class="m-dl-row">
                    <dt class="m-label">Password email</dt>
                    <dd class="m-dl-value">
                        <details class="m-secret">
                            <summary>tampilkan</summary>
                            <span>{{ filled($rekening->password_email) ? $rekening->password_email : '—' }}</span>
                        </details>
                    </dd>
                </div>
            </dl>
        </section>

        @if ($rekening->images->isNotEmpty())
            <section class="m-gallery" aria-label="Gambar pendukung">
                <h2 class="m-meta">// gambar</h2>
                @foreach ($rekening->images as $image)
                    <img
                        class="m-gallery-img"
                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}"
                        alt="Gambar {{ $rekening->nama_nasabah }}"
                        loading="lazy"
                    >
                @endforeach
            </section>
        @endif

        <div class="m-quick">
            <a class="m-btn m-btn--primary" href="{{ route('mobile.rekening.edit', $rekening) }}">
                <x-mobile.icon name="pencil" /> Ubah
            </a>
            <a class="m-btn" href="{{ route('rekening.index') }}">Kembali</a>
        </div>

        <x-mobile.bottom-bar />
    </main>
</x-layouts::mobile>
