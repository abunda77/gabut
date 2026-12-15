<?php

use App\Models\Rekening;
use App\Models\RekeningImage;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Rekening')] class extends Component {
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public ?int $editingRekeningId = null;

    public string $jenis_rekening = Rekening::JENIS_PERSONAL;
    public string $no_grup = '';
    public string $bank = '';
    public string $nama_nasabah = '';
    public string $sub_agent = '';
    public string $nomor_handphone = '';
    public string $nomor_rekening = '';
    public string $nomor_kartu_atm = '';
    public string $valid_thru = '';
    public string $jenis_kartu_atm = '';
    public string $cabang_bank = '';
    public string $alamat_email = '';
    public string $password_email = '';
    public string $username_mbanking = '';
    public string $ibu_kandung = '';

    /**
     * @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile>
     */
    public array $newImages = [];

    public ?int $deletingRekeningId = null;

    public ?int $viewingRekeningId = null;

    public function mount(): void
    {
        $this->authorize('rekening.manage');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Rekening yang sedang dibuka pada modal detail.
     */
    #[Computed]
    public function viewingRekening(): ?Rekening
    {
        if ($this->viewingRekeningId === null) {
            return null;
        }

        return Rekening::query()
            ->with('images')
            ->find($this->viewingRekeningId);
    }

    public function showDetail(int $rekeningId): void
    {
        $this->authorize('rekening.manage');

        $this->viewingRekeningId = $rekeningId;
        unset($this->viewingRekening);

        Flux::modal('rekening-view')->show();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, Rekening>
     */
    #[Computed]
    public function rekenings(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Rekening::query()
            ->withCount('images')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->search)).'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('nama_nasabah', 'like', $term)
                        ->orWhere('nomor_rekening', 'like', $term)
                        ->orWhere('bank', 'like', $term)
                        ->orWhere('no_grup', 'like', $term);
                });
            })
            ->orderBy('id')
            ->paginate(10);
    }

    public function updatingNewImages(): void
    {
        $this->resetValidation('newImages');
        $this->resetValidation('newImages.*');
    }

    /**
     * Gambar yang akan ditampilkan pada formulir: gambar tersimpan + unggahan baru.
     *
     * @return array<int, array{id: int|null, index: int|null, url: string, name: string}>
     */
    #[Computed]
    public function formImages(): array
    {
        $images = [];

        if ($this->editingRekeningId !== null) {
            $rekening = Rekening::query()->with('images')->find($this->editingRekeningId);

            foreach ($rekening?->images ?? [] as $image) {
                $images[] = [
                    'id' => $image->id,
                    'index' => null,
                    'url' => $this->imageUrl($image->path),
                    'name' => (string) $rekening?->nama_nasabah,
                ];
            }
        }

        foreach ($this->newImages as $index => $newImage) {
            try {
                $images[] = [
                    'id' => null,
                    'index' => $index,
                    'url' => $newImage->temporaryUrl(),
                    'name' => (string) $this->nama_nasabah,
                ];
            } catch (\Throwable) {
                // File sementara belum siap (mis. masih diunggah atau gagal validasi).
            }
        }

        return $images;
    }

    /**
     * Hapus gambar yang sudah tersimpan pada rekening yang sedang diubah.
     */
    public function removeStoredImage(int $imageId): void
    {
        $this->authorize('rekening.manage');

        $image = RekeningImage::query()
            ->where('rekening_id', $this->editingRekeningId)
            ->findOrFail($imageId);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        unset($this->formImages);

        Flux::toast(variant: 'success', text: __('Gambar dihapus.'));
    }

    /**
     * Batalkan salah satu gambar yang baru dipilih sebelum disimpan.
     */
    public function removeNewImage(int $index): void
    {
        $this->authorize('rekening.manage');

        unset($this->newImages[$index]);

        $this->newImages = array_values($this->newImages);

        unset($this->formImages);

        $this->resetValidation('newImages');
        $this->resetValidation('newImages.*');
    }

    public function create(): void
    {
        $this->authorize('rekening.manage');

        $this->resetForm();
        $this->editingRekeningId = null;

        Flux::modal('rekening-form')->show();
    }

    public function edit(int $rekeningId): void
    {
        $this->authorize('rekening.manage');

        $rekening = Rekening::query()->findOrFail($rekeningId);

        $this->resetForm();
        $this->editingRekeningId = $rekening->id;
        $this->jenis_rekening = $rekening->jenis_rekening;
        $this->no_grup = (string) $rekening->no_grup;
        $this->bank = $rekening->bank;
        $this->nama_nasabah = $rekening->nama_nasabah;
        $this->sub_agent = (string) $rekening->sub_agent;
        $this->nomor_handphone = (string) $rekening->nomor_handphone;
        $this->nomor_rekening = $rekening->nomor_rekening;
        $this->nomor_kartu_atm = (string) $rekening->nomor_kartu_atm;
        $this->valid_thru = (string) $rekening->valid_thru;
        $this->jenis_kartu_atm = (string) $rekening->jenis_kartu_atm;
        $this->cabang_bank = (string) $rekening->cabang_bank;
        $this->alamat_email = (string) $rekening->alamat_email;
        $this->password_email = (string) $rekening->password_email;
        $this->username_mbanking = (string) $rekening->username_mbanking;
        $this->ibu_kandung = (string) $rekening->ibu_kandung;

        Flux::modal('rekening-form')->show();
    }

    public function save(): void
    {
        $this->authorize('rekening.manage');

        $rekening = $this->editingRekeningId !== null
            ? Rekening::query()->findOrFail($this->editingRekeningId)
            : null;

        $validated = $this->validate([
            'jenis_rekening' => ['required', 'in:'.Rekening::JENIS_PERSONAL.','.Rekening::JENIS_PT],
            'bank' => ['required', 'string', 'max:255'],
            'nama_nasabah' => ['required', 'string', 'max:255'],
            'nomor_rekening' => ['required', 'string', 'max:255'],
            'no_grup' => ['nullable', 'string', 'max:255'],
            'sub_agent' => ['nullable', 'string', 'max:255'],
            'nomor_handphone' => ['nullable', 'string', 'max:255'],
            'nomor_kartu_atm' => ['nullable', 'string', 'max:255'],
            'valid_thru' => ['nullable', 'string', 'regex:/^\d{2}\/\d{2}$/'],
            'jenis_kartu_atm' => ['nullable', 'string', 'max:255'],
            'cabang_bank' => ['nullable', 'string', 'max:255'],
            'alamat_email' => ['nullable', 'string', 'email', 'max:255'],
            'password_email' => ['nullable', 'string', 'max:255'],
            'username_mbanking' => ['nullable', 'string', 'max:255'],
            'ibu_kandung' => ['nullable', 'string', 'max:255'],
            'newImages' => ['array'],
            'newImages.*' => ['image', 'max:5120'],
        ]);

        $attributes = [
            'jenis_rekening' => $validated['jenis_rekening'],
            'no_grup' => $validated['no_grup'] ?: null,
            'bank' => $validated['bank'],
            'nama_nasabah' => $validated['nama_nasabah'],
            'sub_agent' => $validated['sub_agent'] ?? null,
            'nomor_handphone' => $validated['nomor_handphone'] ?? null,
            'nomor_rekening' => $validated['nomor_rekening'],
            'nomor_kartu_atm' => $validated['nomor_kartu_atm'] ?? null,
            'valid_thru' => $validated['valid_thru'] ?? null,
            'jenis_kartu_atm' => $validated['jenis_kartu_atm'] ?? null,
            'cabang_bank' => $validated['cabang_bank'] ?? null,
            'alamat_email' => $validated['alamat_email'] ?? null,
            'password_email' => $validated['password_email'] ?? null,
            'username_mbanking' => $validated['username_mbanking'] ?? null,
            'ibu_kandung' => $validated['ibu_kandung'] ?? null,
        ];

        if ($rekening === null) {
            $rekening = Rekening::query()->create($attributes);
        } else {
            $rekening->fill($attributes)->save();
        }

        foreach ($this->newImages as $image) {
            $rekening->images()->create([
                'path' => $image->store('rekening', 'public'),
            ]);
        }

        $this->resetForm();
        $this->editingRekeningId = null;
        Flux::modal('rekening-form')->close();
        Flux::toast(variant: 'success', text: $rekening->wasRecentlyCreated ? __('Rekening dibuat.') : __('Rekening diperbarui.'));
    }

    public function confirmDelete(int $rekeningId): void
    {
        $this->authorize('rekening.manage');

        $this->deletingRekeningId = $rekeningId;

        Flux::modal('rekening-delete')->show();
    }

    public function delete(): void
    {
        $this->authorize('rekening.manage');

        if ($this->deletingRekeningId === null) {
            return;
        }

        $rekening = Rekening::query()->with('images')->findOrFail($this->deletingRekeningId);

        foreach ($rekening->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $rekening->delete();

        $this->deletingRekeningId = null;
        Flux::modal('rekening-delete')->close();
        Flux::toast(variant: 'success', text: __('Rekening dihapus.'));
    }

    public function resetForm(): void
    {
        $this->reset([
            'jenis_rekening',
            'no_grup',
            'bank',
            'nama_nasabah',
            'sub_agent',
            'nomor_handphone',
            'nomor_rekening',
            'nomor_kartu_atm',
            'valid_thru',
            'jenis_kartu_atm',
            'cabang_bank',
            'alamat_email',
            'password_email',
            'username_mbanking',
            'ibu_kandung',
            'newImages',
        ]);

        $this->jenis_rekening = Rekening::JENIS_PERSONAL;
        $this->resetValidation();
    }

    public function deletingRekeningName(): string
    {
        return $this->deletingRekeningId !== null
            ? (string) Rekening::query()->whereKey($this->deletingRekeningId)->value('nama_nasabah')
            : '';
    }

    /**
     * URL publik gambar rekening.
     */
    public function imageUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}; ?>

<section class="w-full">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <header class="grid gap-4">
                <p class="dash-meta">{{ __('Data nasabah') }}</p>

                <h1 class="dash-title">{{ __('Rekening') }}</h1>

                <p class="dash-lede">
                    {{ __('Kelola data rekening nasabah beserta gambar pendukungnya.') }}
                </p>
            </header>

            <section class="dash-panel p-2" aria-labelledby="rekening-table-title">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-2">
                    <h2 id="rekening-table-title" class="dash-panel-title">{{ __('Daftar rekening') }}</h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            type="search"
                            :placeholder="__('Cari nasabah, bank, atau nomor rekening...')"
                            icon="magnifying-glass"
                            class="w-full sm:w-72"
                        />

                        <flux:button variant="primary" icon="plus" wire:click="create">
                            {{ __('Tambah rekening') }}
                        </flux:button>
                    </div>
                </div>

                <flux:table :paginate="$this->rekenings" class="border-t border-[var(--d-rule)]">
                    <flux:table.columns>
                        <flux:table.column>{{ __('Nasabah') }}</flux:table.column>
                        <flux:table.column>{{ __('Jenis') }}</flux:table.column>
                        <flux:table.column>{{ __('No. Rekening') }}</flux:table.column>
                        <flux:table.column>{{ __('No. Grup') }}</flux:table.column>
                        <flux:table.column>{{ __('Sub-Agent') }}</flux:table.column>
                        <flux:table.column>{{ __('No. HP') }}</flux:table.column>
                        <flux:table.column>{{ __('Gambar') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Aksi') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->rekenings as $listedRekening)
                            <flux:table.row :key="$listedRekening->id">
                                <flux:table.cell>
                                    <span class="block font-medium text-[var(--d-ink)]">{{ $listedRekening->nama_nasabah }}</span>
                                    <span class="block text-xs text-[var(--d-muted)]">{{ $listedRekening->bank }}</span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span @class([
                                        'dash-status',
                                        'dash-status--jade' => $listedRekening->jenis_rekening === Rekening::JENIS_PERSONAL,
                                        'dash-status--amber' => $listedRekening->jenis_rekening === Rekening::JENIS_PT,
                                    ])>
                                        {{ $listedRekening->jenis_rekening === Rekening::JENIS_PT ? 'PT' : 'Personal' }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedRekening->nomor_rekening }}
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedRekening->no_grup ?: '—' }}
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedRekening->sub_agent ?: '—' }}
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedRekening->nomor_handphone ?: '—' }}
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="dash-status">{{ $listedRekening->images_count }}</span>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="eye"
                                            wire:click="showDetail({{ $listedRekening->id }})"
                                            :aria-label="__('Lihat :name', ['name' => $listedRekening->nama_nasabah])"
                                        >
                                            {{ __('Lihat') }}
                                        </flux:button>

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil"
                                            wire:click="edit({{ $listedRekening->id }})"
                                            :aria-label="__('Ubah :name', ['name' => $listedRekening->nama_nasabah])"
                                        >
                                            {{ __('Ubah') }}
                                        </flux:button>

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-[var(--d-rose)]"
                                            wire:click="confirmDelete({{ $listedRekening->id }})"
                                            :aria-label="__('Hapus :name', ['name' => $listedRekening->nama_nasabah])"
                                        >
                                            {{ __('Hapus') }}
                                        </flux:button>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="8">
                                    <p class="dash-row-desc py-4">{{ __('Tidak ada rekening yang cocok.') }}</p>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </section>
        </div>

        <flux:modal name="rekening-form" class="w-full max-w-2xl" :dismissible="true">
            <form wire:submit="save" class="space-y-5" x-data="{ uploadingImages: false }">
                <flux:heading level="2">
                    {{ $editingRekeningId !== null ? __('Ubah rekening') : __('Tambah rekening') }}
                </flux:heading>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="jenis_rekening" :label="__('Jenis rekening')">
                        <option value="{{ Rekening::JENIS_PERSONAL }}">Personal</option>
                        <option value="{{ Rekening::JENIS_PT }}">PT</option>
                    </flux:select>

                    <flux:input wire:model="no_grup" :label="__('No. Grup')" type="text" />

                    <flux:select wire:model="bank" :label="__('Bank')" required>
                        <option value="">{{ __('Pilih bank') }}</option>
                        @foreach (Rekening::BANKS as $bankName)
                            <option value="{{ $bankName }}">{{ $bankName }}</option>
                        @endforeach
                    </flux:select>

                    <flux:input wire:model="nama_nasabah" :label="__('Nama nasabah')" type="text" required />

                    <flux:input wire:model="sub_agent" :label="__('Sub-Agent')" type="text" />

                    <flux:input wire:model="nomor_handphone" :label="__('Nomor handphone')" type="text" />

                    <flux:input wire:model="nomor_rekening" :label="__('Nomor rekening')" type="text" required />

                    <flux:input wire:model="nomor_kartu_atm" :label="__('Nomor kartu ATM')" type="text" />

                    <flux:input wire:model="valid_thru" :label="__('Valid / Thru')" type="text" placeholder="MM/YY" />

                    <flux:input wire:model="jenis_kartu_atm" :label="__('Jenis kartu ATM')" type="text" />

                    <flux:input wire:model="cabang_bank" :label="__('Cabang bank')" type="text" />

                    <flux:input wire:model="alamat_email" :label="__('Alamat email')" type="email" />

                    <flux:input wire:model="password_email" :label="__('Password email')" type="text" />

                    <flux:input wire:model="username_mbanking" :label="__('Username M-Banking')" type="text" />

                    <flux:input wire:model="ibu_kandung" :label="__('Ibu kandung')" type="text" />
                </div>

                <div>
                    <label class="dash-meta mb-2 block" for="rekening-images">{{ __('Gambar (bisa pilih banyak)') }}</label>

                    @if ($this->formImages !== [])
                        <div class="mb-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($this->formImages as $formImage)
                                <div class="relative">
                                    <a
                                        href="{{ $formImage['url'] }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="block overflow-hidden rounded-lg border border-[var(--d-rule)]"
                                    >
                                        <img
                                            src="{{ $formImage['url'] }}"
                                            alt="{{ __('Gambar rekening :name', ['name' => $formImage['name']]) }}"
                                            class="h-24 w-full object-cover"
                                            loading="lazy"
                                        />
                                    </a>

                                    @if ($formImage['id'] !== null)
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            icon="trash"
                                            class="absolute top-1 end-1"
                                            wire:click="removeStoredImage({{ $formImage['id'] }})"
                                            wire:confirm="{{ __('Hapus gambar ini?') }}"
                                        >
                                            <span class="sr-only">{{ __('Hapus gambar') }}</span>
                                        </flux:button>
                                    @else
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="x-mark"
                                            class="absolute top-1 end-1"
                                            wire:click="removeNewImage({{ $formImage['index'] }})"
                                        >
                                            <span class="sr-only">{{ __('Batalkan gambar') }}</span>
                                        </flux:button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <input
                        id="rekening-images"
                        type="file"
                        multiple
                        wire:model="newImages"
                        accept="image/*"
                        class="block w-full text-sm text-[var(--d-muted)]"
                        x-on:livewire-upload-start="uploadingImages = true"
                        x-on:livewire-upload-finish="uploadingImages = false"
                        x-on:livewire-upload-cancel="uploadingImages = false"
                        x-on:livewire-upload-error="uploadingImages = false"
                    />

                    <p class="dash-meta mt-2" x-show="uploadingImages" x-cloak>
                        {{ __('Mengunggah gambar...') }}
                    </p>

                    @error('newImages.*')
                        <p class="dash-status dash-status--rose mt-2">{{ $message }}</p>
                    @enderror
                </div>

                @if ($errors->any())
                    <p class="dash-status dash-status--rose">{{ __('Periksa kembali isian formulir.') }}</p>
                @endif

                <div class="flex items-center justify-end gap-2 pt-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('rekening-form').close()">
                        {{ __('Batal') }}
                    </flux:button>

                    <flux:button
                        variant="primary"
                        type="submit"
                        x-bind:disabled="uploadingImages"
                    >
                        {{ __('Simpan') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="rekening-view" class="w-full max-w-2xl" :dismissible="true">
            @if ($this->viewingRekening !== null)
                @php($detailRekening = $this->viewingRekening)

                <div class="space-y-5">
                    <flux:heading level="2">{{ $detailRekening->nama_nasabah }}</flux:heading>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="dash-status">{{ $detailRekening->bank }}</span>

                        <span @class([
                            'dash-status',
                            'dash-status--jade' => $detailRekening->jenis_rekening === Rekening::JENIS_PERSONAL,
                            'dash-status--amber' => $detailRekening->jenis_rekening === Rekening::JENIS_PT,
                        ])>
                            {{ $detailRekening->jenis_rekening === Rekening::JENIS_PT ? 'PT' : 'Personal' }}
                        </span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            __('No. Rekening') => $detailRekening->nomor_rekening,
                            __('No. Grup') => $detailRekening->no_grup,
                            __('Sub-Agent') => $detailRekening->sub_agent,
                            __('Nomor handphone') => $detailRekening->nomor_handphone,
                            __('Nomor kartu ATM') => $detailRekening->nomor_kartu_atm,
                            __('Valid / Thru') => $detailRekening->valid_thru,
                            __('Jenis kartu ATM') => $detailRekening->jenis_kartu_atm,
                            __('Cabang bank') => $detailRekening->cabang_bank,
                            __('Alamat email') => $detailRekening->alamat_email,
                            __('Username M-Banking') => $detailRekening->username_mbanking,
                            __('Ibu kandung') => $detailRekening->ibu_kandung,
                        ] as $label => $value)
                            <div class="dash-fact">
                                <span class="dash-meta">{{ $label }}</span>
                                <span class="dash-fact-value">{{ $value ?: '—' }}</span>
                            </div>
                        @endforeach
                    </div>

                    <flux:separator />

                    <div class="space-y-3">
                        <p class="dash-meta">{{ __('Gambar') }}</p>

                        @forelse ($detailRekening->images as $image)
                            <a
                                href="{{ $this->imageUrl($image->path) }}"
                                target="_blank"
                                rel="noopener"
                                class="block overflow-hidden rounded-lg border border-[var(--d-rule)]"
                            >
                                <img
                                    src="{{ $this->imageUrl($image->path) }}"
                                    alt="{{ __('Gambar rekening :name', ['name' => $detailRekening->nama_nasabah]) }}"
                                    class="h-40 w-full object-cover"
                                    loading="lazy"
                                />
                            </a>
                        @empty
                            <p class="dash-row-desc">{{ __('Belum ada gambar.') }}</p>
                        @endforelse
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <flux:button variant="ghost" x-on:click="$flux.modal('rekening-view').close()">
                            {{ __('Tutup') }}
                        </flux:button>

                        <flux:button
                            variant="primary"
                            icon="pencil"
                            wire:click="edit({{ $detailRekening->id }})"
                            x-on:click="$flux.modal('rekening-view').close()"
                        >
                            {{ __('Ubah') }}
                        </flux:button>
                    </div>
                </div>
            @endif
        </flux:modal>

        <flux:modal name="rekening-delete" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Hapus rekening') }}</flux:heading>

                <p class="dash-row-desc">
                    {{ __('Rekening :name akan dihapus permanen beserta gambarnya. Lanjutkan?', ['name' => $this->deletingRekeningName()]) }}
                </p>

                <div class="flex items-center justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('rekening-delete').close()">
                        {{ __('Batal') }}
                    </flux:button>

                    <flux:button variant="danger" wire:click="delete">
                        {{ __('Hapus') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</section>
