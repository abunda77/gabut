@php
    $sections = [
        'Identitas' => [
            ['nama_nasabah', 'Nama nasabah', 'text', 'required'],
            ['bank', 'Bank', 'text', 'required'],
            ['cabang_bank', 'Cabang bank', 'text', null],
        ],
        'Nomor' => [
            ['nomor_rekening', 'Nomor rekening', 'text', 'required'],
            ['no_grup', 'No. grup', 'text', null],
            ['nomor_handphone', 'Nomor handphone', 'tel', null],
            ['sub_agent', 'Sub-agent', 'text', null],
        ],
        'Kartu ATM' => [
            ['nomor_kartu_atm', 'Nomor kartu ATM', 'text', null],
            ['valid_thru', 'Valid thru (MM/YY)', 'text', null],
            ['jenis_kartu_atm', 'Jenis kartu ATM', 'text', null],
        ],
        'Kredensial' => [
            ['alamat_email', 'Alamat email', 'email', null],
            ['password_email', 'Password email', 'password', null],
            ['username_mbanking', 'Username m-banking', 'text', null],
            ['ibu_kandung', 'Ibu kandung', 'text', null],
        ],
    ];
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="m-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <fieldset class="m-fieldset">
        <legend class="m-meta">Identitas</legend>

        <div class="m-field">
            <span class="m-label">Jenis rekening</span>
            <div class="m-segmented" role="radiogroup" aria-label="Jenis rekening">
                @foreach ([
                    \App\Models\Rekening::JENIS_PERSONAL => 'Personal',
                    \App\Models\Rekening::JENIS_PT => 'PT',
                ] as $value => $text)
                    <label class="m-segmented-item">
                        <input
                            type="radio"
                            name="jenis_rekening"
                            value="{{ $value }}"
                            @checked(old('jenis_rekening', $rekening?->jenis_rekening ?? \App\Models\Rekening::JENIS_PERSONAL) === $value)
                        >
                        <span>{{ $text }}</span>
                    </label>
                @endforeach
            </div>
            @error('jenis_rekening')
                <p class="m-error">{{ $message }}</p>
            @enderror
        </div>

        @foreach ($sections['Identitas'] as [$name, $label, $type, $required])
            <div class="m-field">
                <label class="m-label" for="{{ $name }}">
                    {{ $label }}@if ($required) * @endif
                </label>
                <input
                    class="m-input"
                    id="{{ $name }}"
                    name="{{ $name }}"
                    type="{{ $type }}"
                    value="{{ old($name, $rekening?->{$name} ?? '') }}"
                    @if ($required) required @endif
                    @if ($name === 'bank') list="bank-options" autocomplete="off" @endif
                >
                @error($name)
                    <p class="m-error">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </fieldset>

    <fieldset class="m-fieldset">
        <legend class="m-meta">Nomor</legend>

        @foreach ($sections['Nomor'] as [$name, $label, $type, $required])
            <div class="m-field">
                <label class="m-label" for="{{ $name }}">
                    {{ $label }}@if ($required) * @endif
                </label>
                <input
                    class="m-input"
                    id="{{ $name }}"
                    name="{{ $name }}"
                    type="{{ $type }}"
                    value="{{ old($name, $rekening?->{$name} ?? '') }}"
                    @if ($required) required @endif
                    @if (in_array($name, ['nomor_rekening', 'nomor_handphone'], true)) inputmode="numeric" @endif
                    @if ($name === 'nomor_handphone') autocomplete="tel" @endif
                >
                @error($name)
                    <p class="m-error">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </fieldset>

    <fieldset class="m-fieldset">
        <legend class="m-meta">Kartu ATM</legend>

        @foreach ($sections['Kartu ATM'] as [$name, $label, $type, $required])
            <div class="m-field">
                <label class="m-label" for="{{ $name }}">{{ $label }}</label>
                <input
                    class="m-input"
                    id="{{ $name }}"
                    name="{{ $name }}"
                    type="{{ $type }}"
                    value="{{ old($name, $rekening?->{$name} ?? '') }}"
                    @if ($name === 'nomor_kartu_atm') inputmode="numeric" @endif
                    @if ($name === 'valid_thru') placeholder="MM/YY" inputmode="numeric" @endif
                >
                @error($name)
                    <p class="m-error">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </fieldset>

    <fieldset class="m-fieldset">
        <legend class="m-meta">Kredensial</legend>

        @foreach ($sections['Kredensial'] as [$name, $label, $type, $required])
            <div class="m-field">
                <label class="m-label" for="{{ $name }}">{{ $label }}</label>
                <div class="{{ $type === 'password' ? 'm-search-row' : '' }}">
                    <input
                        class="m-input"
                        id="{{ $name }}"
                        name="{{ $name }}"
                        type="{{ $type }}"
                        value="{{ old($name, $rekening?->{$name} ?? '') }}"
                        @if ($name === 'alamat_email') autocomplete="off" @endif
                        @if ($type === 'password') autocomplete="new-password" @endif
                    >
                    @if ($type === 'password')
                        <button type="button" class="m-btn" data-password-toggle="{{ $name }}">lihat</button>
                    @endif
                </div>
                @error($name)
                    <p class="m-error">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </fieldset>

    <fieldset class="m-fieldset">
        <legend class="m-meta">Gambar</legend>

        <div class="m-field">
            <label class="m-label" for="images">Tambah gambar (boleh lebih dari satu, maks 5 MB per file)</label>
            <input
                class="m-input"
                id="images"
                name="images[]"
                type="file"
                accept="image/*"
                multiple
                data-image-preview="m-image-preview"
            >
            <div class="m-thumbs" id="m-image-preview" hidden></div>
            @error('images')
                <p class="m-error">{{ $message }}</p>
            @enderror
            @error('images.*')
                <p class="m-error">{{ $message }}</p>
            @enderror
        </div>
    </fieldset>

    <button type="submit" class="m-btn m-btn--primary">
        <span class="m-prompt">$</span> {{ $submitLabel }}
    </button>
</form>

<datalist id="bank-options">
    @foreach (\App\Models\Rekening::BANKS as $bankName)
        <option value="{{ $bankName }}"></option>
    @endforeach
</datalist>
