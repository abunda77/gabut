<?php

use App\Models\ActivityLog;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Activity Log')] class extends Component {
    use WithPagination;

    public string $search = '';

    public string $method = '';

    public string $status = '';

    public int $perPage = 15;

    public string $sortDirection = 'desc';

    public ?int $viewingLogId = null;

    public function mount(): void
    {
        $this->authorize('activities.manage');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingMethod(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function sortByCreatedAt(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    #[Computed]
    public function logs(): LengthAwarePaginator
    {
        return ActivityLog::query()
            ->search($this->search)
            ->filterMethod($this->method)
            ->filterStatus($this->status)
            ->orderBy('created_at', $this->sortDirection)
            ->orderBy('id', $this->sortDirection)
            ->paginate($this->perPage);
    }

    #[Computed]
    public function viewingLog(): ?ActivityLog
    {
        if ($this->viewingLogId === null) {
            return null;
        }

        return ActivityLog::query()->find($this->viewingLogId);
    }

    public function showDetail(int $logId): void
    {
        $this->authorize('activities.manage');

        $this->viewingLogId = $logId;
        unset($this->viewingLog);

        Flux::modal('activity-view')->show();
    }

    public function confirmClear(): void
    {
        $this->authorize('activities.manage');

        Flux::modal('activity-clear')->show();
    }

    public function clear(): void
    {
        $this->authorize('activities.manage');

        ActivityLog::query()->delete();

        $this->viewingLogId = null;
        $this->resetPage();
        unset($this->logs, $this->viewingLog);

        Flux::modal('activity-clear')->close();
        Flux::toast(variant: 'success', text: __('Log aktivitas dibersihkan.'));
    }
};
?>

<section class="w-full">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <header class="grid gap-4">
                <p class="dash-meta">{{ __('Monitoring') }}</p>

                <h1 class="dash-title">{{ __('Activity Log') }}</h1>

                <p class="dash-lede">
                    {{ __('Riwayat aktivitas request terakhir beserta detail teknisnya.') }}
                </p>
            </header>

            <section class="dash-panel p-2" aria-labelledby="activity-table-title">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-3">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        type="search"
                        :placeholder="__('Cari URL, route, IP, atau user...')"
                        icon="magnifying-glass"
                        class="w-full sm:w-72"
                    />

                    <flux:select wire:model.live="method" class="w-full sm:w-40">
                        <option value="">{{ __('All Methods') }}</option>
                        @foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $methodOption)
                            <option value="{{ $methodOption }}">{{ $methodOption }}</option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="status" class="w-full sm:w-40">
                        <option value="">{{ __('All Status') }}</option>
                        @foreach (['2xx', '3xx', '4xx', '5xx'] as $statusOption)
                            <option value="{{ $statusOption }}">{{ $statusOption }}</option>
                        @endforeach
                    </flux:select>

                    <flux:spacer />

                    <flux:select wire:model.live="perPage" class="w-28">
                        @foreach ([15, 25, 50, 100] as $perPageOption)
                            <option value="{{ $perPageOption }}">{{ $perPageOption }} / {{ __('page') }}</option>
                        @endforeach
                    </flux:select>

                    <flux:button
                        variant="danger"
                        icon="trash"
                        wire:click="confirmClear"
                        :aria-label="__('Clear Activity Log')"
                    >
                        {{ __('Clear Activity Log') }}
                    </flux:button>
                </div>

                <flux:table :paginate="$this->logs" class="border-t border-[var(--d-rule)]">
                    <flux:table.columns>
                        <flux:table.column class="w-20">{{ __('Method') }}</flux:table.column>
                        <flux:table.column class="w-20">{{ __('Status') }}</flux:table.column>
                        <flux:table.column>{{ __('URL') }}</flux:table.column>
                        <flux:table.column class="w-32">{{ __('Remote IP') }}</flux:table.column>
                        <flux:table.column class="w-36">{{ __('User') }}</flux:table.column>

                        <flux:table.column
                            class="w-40"
                            sortable
                            :sorted="true"
                            :direction="$sortDirection"
                            wire:click="sortByCreatedAt"
                        >
                            {{ __('Created At') }}
                        </flux:table.column>

                        <flux:table.column class="w-28">{{ __('Times Ago') }}</flux:table.column>
                        <flux:table.column class="w-20" align="end">{{ __('View') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->logs as $listedLog)
                            <flux:table.row :key="$listedLog->id">
                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$listedLog->methodColor()">
                                        {{ $listedLog->method }}
                                    </flux:badge>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$listedLog->statusColor()">
                                        {{ $listedLog->status_code }}
                                    </flux:badge>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="dash-row-title max-w-full truncate" title="{{ $listedLog->url }}">
                                        {{ $listedLog->url }}
                                    </span>
                                    <span class="dash-row-desc max-w-full" title="{{ $listedLog->route_name }}">
                                        {{ $listedLog->route_name ?: '—' }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    @if ($listedLog->ip_address)
                                        <a
                                            href="https://check-host.net/ip-info?host={{ urlencode($listedLog->ip_address) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="dash-row-desc max-w-full font-mono text-xs underline decoration-dotted underline-offset-2 hover:text-[var(--d-ink)]"
                                            title="{{ __('Cek info IP :ip di check-host.net', ['ip' => $listedLog->ip_address]) }}"
                                        >
                                            {{ $listedLog->ip_address }}
                                        </a>
                                    @else
                                        <span class="dash-row-desc max-w-full font-mono text-xs">—</span>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="dash-row-title max-w-full truncate" title="{{ $listedLog->user_name }}">
                                        {{ $listedLog->user_name ?: __('Guest') }}
                                    </span>
                                    @if ($listedLog->guard)
                                        <span class="dash-row-desc max-w-full">{{ $listedLog->guard }}</span>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    <span class="dash-row-desc max-w-full" title="{{ $listedLog->created_at->format('d M Y H:i:s') }}">
                                        {{ $listedLog->created_at->format('d M Y H:i:s') }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    <span class="dash-row-desc max-w-full" title="{{ $listedLog->created_at->diffForHumans() }}">
                                        {{ $listedLog->created_at->diffForHumans() }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="eye"
                                            wire:click="showDetail({{ $listedLog->id }})"
                                            :aria-label="__('Lihat detail request :url', ['url' => $listedLog->url])"
                                        />

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="no-symbol"
                                            class="text-[var(--d-rose)]"
                                            :href="route('admin.blocked-ips', ['ip' => $listedLog->ip_address])"
                                            :aria-label="__('Blokir :ip', ['ip' => $listedLog->ip_address])"
                                        />
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="8">
                                    <p class="dash-row-desc py-4">{{ __('Belum ada aktivitas yang cocok.') }}</p>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </section>
        </div>

        <flux:modal name="activity-view" class="w-full max-w-2xl">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Detail request') }}</flux:heading>

                @if ($this->viewingLog !== null)
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Method') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->method }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Status') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->status_code }}</span>
                        </div>

                        <div class="dash-fact sm:col-span-2">
                            <span class="dash-meta">{{ __('URL') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->url }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Route') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->route_name ?: '—' }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Remote IP') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->ip_address }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('User') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->user_name ?: __('Guest') }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Guard') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->guard ?: '—' }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Waktu') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->created_at->format('d M Y H:i:s') }}</span>
                        </div>

                        <div class="dash-fact">
                            <span class="dash-meta">{{ __('Durasi') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->duration_ms ?? 0 }} ms</span>
                        </div>

                        <div class="dash-fact sm:col-span-2">
                            <span class="dash-meta">{{ __('User agent') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->user_agent ?: '—' }}</span>
                        </div>

                        <div class="dash-fact sm:col-span-2">
                            <span class="dash-meta">{{ __('Referer') }}</span>
                            <span class="dash-fact-value">{{ $this->viewingLog->referer ?: '—' }}</span>
                        </div>

                        @if ($this->viewingLog->error)
                            <div class="dash-fact sm:col-span-2">
                                <span class="dash-meta">{{ __('Error') }}</span>
                                <span class="dash-fact-value text-[var(--d-rose)]">{{ $this->viewingLog->error }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <flux:button variant="ghost" x-on:click="$flux.modal('activity-view').close()">
                            {{ __('Tutup') }}
                        </flux:button>

                        <flux:button
                            variant="danger"
                            icon="no-symbol"
                            :href="route('admin.blocked-ips', ['ip' => $this->viewingLog->ip_address])"
                        >
                            {{ __('Blokir IP ini') }}
                        </flux:button>
                    </div>
                @endif
            </div>
        </flux:modal>

        <flux:modal name="activity-clear" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Clear Activity Log') }}</flux:heading>

                <p class="dash-row-desc">
                    {{ __('Semua baris log aktivitas akan dihapus permanen. Lanjutkan?') }}
                </p>

                <div class="flex items-center justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('activity-clear').close()">
                        {{ __('Batal') }}
                    </flux:button>

                    <flux:button variant="danger" wire:click="clear">
                        {{ __('Hapus semua log') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</section>
