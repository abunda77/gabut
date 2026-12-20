<?php

use App\Models\ActivityLog;
use App\Models\BlockedIp;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Blocked IPs')] class extends Component {
    use WithPagination;

    public string $search = '';

    public string $filterState = '';

    public ?string $editingBlockedIpId = null;

    public string $ipAddress = '';

    public string $reason = '';

    public string $blockedUntil = '';

    public bool $permanent = true;

    public ?string $deletingBlockedIpId = null;

    public ?string $viewingBlockedIpId = null;

    /**
     * Halaman Activity menautkan ke sini dengan ?ip=... untuk mengisi form.
     */
    public function mount(): void
    {
        $this->authorize('ip-blocking.manage');

        $ip = trim((string) request()->query('ip', ''));

        if ($ip === '') {
            return;
        }

        $existing = BlockedIp::query()->where('ip_address', $ip)->first();

        if ($existing !== null) {
            $this->edit($existing->id);

            return;
        }

        $this->create();
        $this->ipAddress = $ip;
        $this->reason = __('Diblokir dari menu Activity.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterState(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, BlockedIp>
     */
    #[Computed]
    public function blockedIps(): LengthAwarePaginator
    {
        return BlockedIp::query()
            ->with('blocker')
            ->search($this->search)
            ->filterState($this->filterState)
            ->orderByDesc('created_at')
            ->paginate(15);
    }

    /**
     * Kandidat blokir: IP dengan response 4xx/5xx terbanyak pada rentang waktu.
     * Hanya saran; tidak pernah memblokir otomatis.
     *
     * @return Collection<int, object{ip_address: string, failures: int, last_seen: Carbon}>
     */
    #[Computed]
    public function candidates(): Collection
    {
        $hours = (int) config('ip-blocking.candidate_window_hours', 24);
        $minimum = (int) config('ip-blocking.candidate_min_failures', 5);

        return ActivityLog::query()
            ->select('ip_address', DB::raw('count(*) as failures'), DB::raw('max(created_at) as last_seen'))
            ->where('status_code', '>=', 400)
            ->where('created_at', '>=', now()->subHours($hours))
            ->whereNotIn('ip_address', BlockedIp::query()->select('ip_address'))
            ->groupBy('ip_address')
            ->havingRaw('count(*) >= ?', [$minimum])
            ->orderByDesc('failures')
            ->limit((int) config('ip-blocking.candidate_limit', 10))
            ->get()
            ->each(function (object $row): void {
                $row->failures = (int) $row->failures;
                $row->last_seen = Carbon::parse($row->last_seen);
            });
    }

    #[Computed]
    public function viewingBlockedIp(): ?BlockedIp
    {
        if ($this->viewingBlockedIpId === null) {
            return null;
        }

        return BlockedIp::query()->with('blocker')->find($this->viewingBlockedIpId);
    }

    public function create(): void
    {
        $this->authorize('ip-blocking.manage');

        $this->resetForm();
        $this->editingBlockedIpId = null;

        Flux::modal('blocked-ip-form')->show();
    }

    public function edit(string $blockedIpId): void
    {
        $this->authorize('ip-blocking.manage');

        $blocked = BlockedIp::query()->findOrFail($blockedIpId);

        $this->resetForm();
        $this->editingBlockedIpId = $blocked->id;
        $this->ipAddress = $blocked->ip_address;
        $this->reason = $blocked->reason ?? '';
        $this->permanent = $blocked->blocked_until === null;
        $this->blockedUntil = $blocked->blocked_until?->format('Y-m-d\TH:i') ?? '';

        Flux::modal('blocked-ip-form')->show();
    }

    /**
     * Isi form dari kandidat yang disarankan.
     */
    public function blockCandidate(string $ip): void
    {
        $this->authorize('ip-blocking.manage');

        $this->create();
        $this->ipAddress = $ip;
        $this->reason = __('Terlalu banyak permintaan gagal pada menu Activity.');
    }

    public function save(): void
    {
        $this->authorize('ip-blocking.manage');

        $this->validate([
            'ipAddress' => [
                'required', 'string', 'max:45', 'ip',
                Rule::unique('blocked_ips', 'ip_address')->ignore($this->editingBlockedIpId),
            ],
            'reason' => ['nullable', 'string', 'max:255'],
            'blockedUntil' => $this->permanent
                ? ['nullable', 'date', 'after:now']
                : ['required', 'date', 'after:now'],
        ], [
            'ipAddress.required' => __('Alamat IP wajib diisi.'),
            'ipAddress.ip' => __('Format alamat IP tidak valid.'),
            'ipAddress.max' => __('Alamat IP maksimal 45 karakter.'),
            'ipAddress.unique' => __('Alamat IP ini sudah ada pada daftar blokir.'),
            'reason.max' => __('Alasan maksimal 255 karakter.'),
            'blockedUntil.required' => __('Tanggal berakhir wajib diisi untuk blokir sementara.'),
            'blockedUntil.date' => __('Tanggal berakhir tidak valid.'),
            'blockedUntil.after' => __('Tanggal berakhir harus setelah waktu sekarang.'),
        ]);

        // Pengaman: jangan sampai admin mengunci dirinya sendiri.
        if (trim($this->ipAddress) === (string) request()->ip()) {
            $this->addError('ipAddress', __('Anda tidak dapat memblokir alamat IP yang sedang Anda gunakan.'));

            return;
        }

        $attributes = [
            'ip_address' => trim($this->ipAddress),
            'reason' => trim($this->reason) !== '' ? trim($this->reason) : null,
            'blocked_until' => $this->permanent || $this->blockedUntil === ''
                ? null
                : Carbon::parse($this->blockedUntil),
        ];

        if ($this->editingBlockedIpId !== null) {
            BlockedIp::query()->findOrFail($this->editingBlockedIpId)->fill($attributes)->save();

            Flux::toast(variant: 'success', text: __('Daftar blokir IP berhasil diperbarui.'));
        } else {
            BlockedIp::query()->create($attributes + [
                'blocked_by' => auth()->id(),
                'blocked_by_name' => auth()->user()?->name,
            ]);

            Flux::toast(variant: 'success', text: __('Alamat IP berhasil diblokir.'));
        }

        $this->resetForm();
        $this->editingBlockedIpId = null;
        unset($this->blockedIps, $this->candidates);
        Flux::modal('blocked-ip-form')->close();
    }

    /**
     * Aktif/nonaktifkan tanpa menghapus riwayat.
     */
    public function toggleActive(string $blockedIpId): void
    {
        $this->authorize('ip-blocking.manage');

        $blocked = BlockedIp::query()->findOrFail($blockedIpId);
        $blocked->is_active = ! $blocked->is_active;
        $blocked->save();

        unset($this->blockedIps, $this->candidates);

        Flux::toast(variant: 'success', text: $blocked->is_active
            ? __('Blokir IP diaktifkan kembali.')
            : __('Blokir IP dinonaktifkan.'));
    }

    public function confirmDelete(string $blockedIpId): void
    {
        $this->authorize('ip-blocking.manage');

        $this->deletingBlockedIpId = $blockedIpId;

        Flux::modal('blocked-ip-delete')->show();
    }

    public function delete(): void
    {
        $this->authorize('ip-blocking.manage');

        if ($this->deletingBlockedIpId === null) {
            return;
        }

        BlockedIp::query()->findOrFail($this->deletingBlockedIpId)->delete();

        $this->deletingBlockedIpId = null;
        unset($this->blockedIps, $this->candidates);
        Flux::modal('blocked-ip-delete')->close();
        Flux::toast(variant: 'success', text: __('Entri blokir IP berhasil dihapus.'));
    }

    public function showDetail(string $blockedIpId): void
    {
        $this->authorize('ip-blocking.manage');

        $this->viewingBlockedIpId = $blockedIpId;
        unset($this->viewingBlockedIp);

        Flux::modal('blocked-ip-view')->show();
    }

    public function deletingIpAddress(): string
    {
        return $this->deletingBlockedIpId !== null
            ? (string) BlockedIp::query()->whereKey($this->deletingBlockedIpId)->value('ip_address')
            : '';
    }

    private function resetForm(): void
    {
        $this->reset(['editingBlockedIpId', 'ipAddress', 'reason', 'blockedUntil']);
        $this->permanent = true;
        $this->resetValidation();
    }
};
?>

<section class="w-full">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <header class="grid gap-4">
                <p class="dash-meta">{{ __('Monitoring') }}</p>

                <h1 class="dash-title">{{ __('Blocked IPs') }}</h1>

                <p class="dash-lede">
                    {{ __('Daftar alamat IP yang ditolak middleware, beserta kandidat dari log aktivitas.') }}
                </p>
            </header>

            <section
                class="dash-panel border border-[var(--d-amber)]/40 bg-[var(--d-amber-soft)] p-5"
                aria-labelledby="blocked-ip-candidates-title"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="grid gap-1">
                        <h2 id="blocked-ip-candidates-title" class="dash-panel-title">{{ __('Kandidat Blokir') }}</h2>

                        <p class="dash-row-desc">
                            {{ __('IP dengan minimal :min response gagal (4xx/5xx) dalam :hours jam terakhir. Kandidat tidak diblokir otomatis.', [
                                'min' => (int) config('ip-blocking.candidate_min_failures', 5),
                                'hours' => (int) config('ip-blocking.candidate_window_hours', 24),
                            ]) }}
                        </p>
                    </div>

                    <flux:badge size="sm" color="amber">
                        {{ $this->candidates->count() }} {{ __('kandidat') }}
                    </flux:badge>
                </div>

                @if ($this->candidates->isEmpty())
                    <p class="dash-row-desc mt-3">
                        {{ __('Belum ada IP yang mencurigakan pada periode ini.') }}
                    </p>
                @else
                    <table class="mt-3 w-full text-left text-sm">
                        <thead>
                            <tr class="dash-meta">
                                <th class="px-3 py-2 font-semibold">{{ __('IP Address') }}</th>
                                <th class="px-3 py-2 font-semibold">{{ __('Kegagalan') }}</th>
                                <th class="px-3 py-2 font-semibold">{{ __('Terakhir') }}</th>
                                <th class="px-3 py-2 text-center font-semibold">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($this->candidates as $candidate)
                                <tr wire:key="candidate-{{ $candidate->ip_address }}">
                                    <td class="px-3 py-2 font-mono text-xs text-[var(--d-ink)]">
                                        {{ $candidate->ip_address }}
                                    </td>

                                    <td class="px-3 py-2">
                                        <flux:badge size="sm" color="amber">{{ $candidate->failures }}x</flux:badge>
                                    </td>

                                    <td class="px-3 py-2 text-xs text-[var(--d-muted)]">
                                        {{ $candidate->last_seen->format('d M Y H:i') }}
                                    </td>

                                    <td class="px-3 py-2 text-center">
                                        <flux:button
                                            size="sm"
                                            variant="primary"
                                            wire:click="blockCandidate('{{ $candidate->ip_address }}')"
                                        >
                                            {{ __('Blokir') }}
                                        </flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section class="dash-panel p-2" aria-labelledby="blocked-ip-table-title">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-3">
                    <h2 id="blocked-ip-table-title" class="dash-panel-title">{{ __('Daftar blokir') }}</h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            type="search"
                            :placeholder="__('Cari IP, alasan, atau admin...')"
                            icon="magnifying-glass"
                            class="w-full sm:w-72"
                        />

                        <flux:select wire:model.live="filterState" class="w-full sm:w-44">
                            <option value="">{{ __('Semua status') }}</option>
                            <option value="active">{{ __('Aktif') }}</option>
                            <option value="expired">{{ __('Kedaluwarsa') }}</option>
                            <option value="inactive">{{ __('Nonaktif') }}</option>
                        </flux:select>

                        <flux:button variant="primary" icon="plus" wire:click="create">
                            {{ __('Blokir IP') }}
                        </flux:button>
                    </div>
                </div>

                <flux:table :paginate="$this->blockedIps" class="border-t border-[var(--d-rule)]">
                    <flux:table.columns>
                        <flux:table.column class="w-32">{{ __('IP Address') }}</flux:table.column>
                        <flux:table.column class="w-28">{{ __('Status') }}</flux:table.column>
                        <flux:table.column>{{ __('Alasan') }}</flux:table.column>
                        <flux:table.column class="w-32">{{ __('Diblokir oleh') }}</flux:table.column>
                        <flux:table.column class="w-36">{{ __('Berakhir') }}</flux:table.column>
                        <flux:table.column class="w-16">{{ __('Ditolak') }}</flux:table.column>
                        <flux:table.column class="w-24">{{ __('Terakhir Ditolak') }}</flux:table.column>
                        <flux:table.column class="w-28" align="end">{{ __('Aksi') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->blockedIps as $listedBlockedIp)
                            <flux:table.row :key="$listedBlockedIp->id">
                                <flux:table.cell>
                                    <span class="dash-row-desc max-w-full font-mono text-xs" title="{{ $listedBlockedIp->ip_address }}">
                                        {{ $listedBlockedIp->ip_address }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$listedBlockedIp->statusColor()">
                                        {{ $listedBlockedIp->statusLabel() }}
                                    </flux:badge>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="dash-row-desc max-w-full" title="{{ $listedBlockedIp->reason }}">
                                        {{ $listedBlockedIp->reason ?: '—' }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="dash-row-title max-w-full truncate" title="{{ $listedBlockedIp->blocked_by_name ?? $listedBlockedIp->blocker?->name }}">
                                        {{ $listedBlockedIp->blocked_by_name ?? $listedBlockedIp->blocker?->name ?? __('System') }}
                                    </span>
                                    <span class="dash-row-desc max-w-full">{{ $listedBlockedIp->created_at?->format('d M Y H:i') }}</span>
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    <span class="dash-row-desc max-w-full">
                                        {{ $listedBlockedIp->blocked_until?->format('d M Y H:i') ?? __('Permanen') }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$listedBlockedIp->hits > 0 ? 'rose' : 'zinc'">
                                        {{ $listedBlockedIp->hits }}x
                                    </flux:badge>
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    <span class="dash-row-desc max-w-full">
                                        {{ $listedBlockedIp->last_hit_at?->diffForHumans() ?? '—' }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-1">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="eye"
                                            wire:click="showDetail('{{ $listedBlockedIp->id }}')"
                                            :aria-label="__('Lihat :ip', ['ip' => $listedBlockedIp->ip_address])"
                                        />

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil"
                                            wire:click="edit('{{ $listedBlockedIp->id }}')"
                                            :aria-label="__('Ubah :ip', ['ip' => $listedBlockedIp->ip_address])"
                                        />

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            :icon="$listedBlockedIp->is_active ? 'pause' : 'play'"
                                            wire:click="toggleActive('{{ $listedBlockedIp->id }}')"
                                            :aria-label="$listedBlockedIp->is_active
                                                ? __('Nonaktifkan :ip', ['ip' => $listedBlockedIp->ip_address])
                                                : __('Aktifkan :ip', ['ip' => $listedBlockedIp->ip_address])"
                                        />

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-[var(--d-rose)]"
                                            wire:click="confirmDelete('{{ $listedBlockedIp->id }}')"
                                            :aria-label="__('Hapus :ip', ['ip' => $listedBlockedIp->ip_address])"
                                        />
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="8">
                                    <p class="dash-row-desc py-4">{{ __('Belum ada IP yang diblokir.') }}</p>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </section>
        </div>

        <flux:modal name="blocked-ip-form" class="w-full max-w-lg">
            <form wire:submit="save" class="space-y-5">
                <flux:heading level="2">
                    {{ $editingBlockedIpId !== null ? __('Ubah blokir IP') : __('Blokir IP') }}
                </flux:heading>

                <flux:input
                    wire:model="ipAddress"
                    :label="__('Alamat IP')"
                    type="text"
                    required
                    placeholder="203.0.113.9"
                />

                <flux:textarea
                    wire:model="reason"
                    :label="__('Alasan')"
                    rows="3"
                    :placeholder="__('Alasan pemblokiran...')"
                />

                <flux:checkbox wire:model.live="permanent" :label="__('Blokir permanen')" />

                @if (! $permanent)
                    <flux:input
                        wire:model="blockedUntil"
                        :label="__('Berakhir Pada')"
                        type="datetime-local"
                    />
                @endif

                <div class="flex items-center justify-end gap-2 pt-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('blocked-ip-form').close()">
                        {{ __('Batal') }}
                    </flux:button>

                    <flux:button variant="primary" type="submit">
                        {{ $editingBlockedIpId !== null ? __('Simpan Perubahan') : __('Blokir IP') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="blocked-ip-view" class="w-full max-w-lg">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Detail blokir IP') }}</flux:heading>

                @if ($this->viewingBlockedIp !== null)
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('IP Address') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingBlockedIp->ip_address }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Status') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingBlockedIp->statusLabel() }}</span>
                        </div>

                        <div class="dash-fact sm:col-span-2">
                            <span class="dash-meta">{{ __('Alasan') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingBlockedIp->reason ?: '—' }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Diblokir oleh') }}</span>
                            <span class="dash-fact-value">
                                {{ $this->viewingBlockedIp->blocked_by_name ?? $this->viewingBlockedIp->blocker?->name ?? __('System') }}
                            </span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Dibuat') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingBlockedIp->created_at?->format('d M Y H:i') ?? '—' }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Berakhir') }}</span>
                            <span class="dash-fact-value">
                                {{ $this->viewingBlockedIp->blocked_until?->format('d M Y H:i') ?? __('Permanen') }}
                            </span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Ditolak') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingBlockedIp->hits }}x</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Terakhir Ditolak') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingBlockedIp->last_hit_at?->diffForHumans() ?? '—' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <flux:button variant="ghost" x-on:click="$flux.modal('blocked-ip-view').close()">
                            {{ __('Tutup') }}
                        </flux:button>
                    </div>
                @endif
            </div>
        </flux:modal>

        <flux:modal name="blocked-ip-delete" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Hapus blokir IP') }}</flux:heading>

                <p class="dash-row-desc">
                    {{ __('Entri blokir :ip akan dihapus permanen. Lanjutkan?', ['ip' => $this->deletingIpAddress()]) }}
                </p>

                <div class="flex items-center justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('blocked-ip-delete').close()">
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
