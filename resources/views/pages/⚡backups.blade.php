<?php

use App\Actions\RunDatabaseBackup;
use App\Models\DatabaseBackup;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Backup Database')] class extends Component {
    use WithPagination;

    public string $search = '';

    public string $sortDirection = 'desc';

    /**
     * @var array<int, string>
     */
    public array $selected = [];

    public bool $selectPage = false;

    public ?int $deletingBackupId = null;

    public bool $deletingSelected = false;

    public function mount(): void
    {
        $this->authorize('backup.manage');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
        $this->deselectAll();
    }

    public function sortByDate(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->resetPage();
        $this->deselectAll();
    }

    /**
     * @return LengthAwarePaginator<int, DatabaseBackup>
     */
    #[Computed]
    public function backups(): LengthAwarePaginator
    {
        return DatabaseBackup::query()
            ->search($this->search)
            ->orderBy('created_at', $this->sortDirection)
            ->orderBy('id', $this->sortDirection)
            ->paginate(15);
    }

    public function updatedSelectPage(bool $value): void
    {
        $this->selected = $value
            ? $this->backups->getCollection()->pluck('id')->map(fn (int $id): string => (string) $id)->all()
            : [];
    }

    public function updatedSelected(): void
    {
        $this->selectPage = false;
    }

    public function backupNow(): void
    {
        $this->authorize('backup.manage');

        $record = app(RunDatabaseBackup::class)->handle(auth()->user());

        $this->deselectAll();
        unset($this->backups);

        if ($record->isSuccessful()) {
            Flux::toast(variant: 'success', text: __('Backup :file dibuat.', ['file' => $record->filename]));

            return;
        }

        Flux::toast(variant: 'danger', text: __('Backup gagal: :error', ['error' => $record->error]));
    }

    public function confirmDelete(int $backupId): void
    {
        $this->authorize('backup.manage');

        $this->deletingBackupId = $backupId;
        $this->deletingSelected = false;

        Flux::modal('backup-delete')->show();
    }

    public function confirmDeleteSelected(): void
    {
        $this->authorize('backup.manage');

        $this->deletingBackupId = null;
        $this->deletingSelected = true;

        Flux::modal('backup-delete')->show();
    }

    public function delete(): void
    {
        $this->authorize('backup.manage');

        $ids = $this->deletingBackupId !== null
            ? [$this->deletingBackupId]
            : array_map('intval', $this->selected);

        if ($ids === []) {
            return;
        }

        $disk = Storage::disk((string) config('backup.disk', 'local'));

        foreach (DatabaseBackup::query()->whereKey($ids)->get() as $backup) {
            $disk->delete($backup->path);
            $backup->delete();
        }

        $this->deletingBackupId = null;
        $this->deletingSelected = false;
        $this->deselectAll();
        unset($this->backups);

        Flux::modal('backup-delete')->close();
        Flux::toast(variant: 'success', text: __('Backup terhapus.'));
    }

    public function deletingLabel(): string
    {
        if ($this->deletingBackupId !== null) {
            return (string) DatabaseBackup::query()->whereKey($this->deletingBackupId)->value('filename');
        }

        return __(':count backup terpilih', ['count' => count($this->selected)]);
    }

    private function deselectAll(): void
    {
        $this->selected = [];
        $this->selectPage = false;
    }
};
?>

<section class="w-full">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <header class="grid gap-4">
                <p class="dash-meta">{{ __('Sistem') }}</p>

                <h1 class="dash-title">{{ __('Backup Database') }}</h1>

                <p class="dash-lede">{{ __('Kelola backup database sistem') }}</p>
            </header>

            <section class="dash-panel p-2" aria-labelledby="backup-table-title">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-3">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        type="search"
                        :placeholder="__('Cari backup...')"
                        icon="magnifying-glass"
                        class="w-full sm:w-64"
                    />

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($selected !== [])
                            <flux:button
                                variant="ghost"
                                icon="trash"
                                class="text-[var(--d-rose)]"
                                wire:click="confirmDeleteSelected"
                            >
                                {{ __('Hapus terpilih (:count)', ['count' => count($selected)]) }}
                            </flux:button>
                        @endif

                        <flux:button
                            variant="primary"
                            icon="cloud-arrow-down"
                            wire:click="backupNow"
                            wire:loading.attr="disabled"
                            wire:target="backupNow"
                        >
                            <span wire:loading.remove wire:target="backupNow">{{ __('Backup Sekarang') }}</span>
                            <span wire:loading wire:target="backupNow">{{ __('Memproses...') }}</span>
                        </flux:button>
                    </div>
                </div>

                <flux:table :paginate="$this->backups" class="border-t border-[var(--d-rule)]">
                    <flux:table.columns>
                        <flux:table.column class="w-12">
                            <flux:checkbox
                                wire:model.live="selectPage"
                                :aria-label="__('Pilih semua backup pada halaman ini')"
                            />
                        </flux:table.column>

                        <flux:table.column>{{ __('Nama File') }}</flux:table.column>
                        <flux:table.column class="w-24">{{ __('Tipe') }}</flux:table.column>
                        <flux:table.column class="w-24">{{ __('Status') }}</flux:table.column>
                        <flux:table.column class="w-24">{{ __('Ukuran') }}</flux:table.column>

                        <flux:table.column
                            class="w-40"
                            sortable
                            :sorted="true"
                            :direction="$sortDirection"
                            wire:click="sortByDate"
                        >
                            {{ __('Tanggal') }}
                        </flux:table.column>

                        <flux:table.column class="w-24" align="end">{{ __('Aksi') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->backups as $listedBackup)
                            <flux:table.row :key="$listedBackup->id">
                                <flux:table.cell>
                                    <flux:checkbox
                                        wire:model.live="selected"
                                        value="{{ $listedBackup->id }}"
                                        :aria-label="__('Pilih :file', ['file' => $listedBackup->filename])"
                                    />
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="flex items-center gap-2">
                                        <flux:icon.document-text class="size-4 flex-none text-[var(--d-muted)]" />
                                        <span class="dash-row-title min-w-0 max-w-full truncate" title="{{ $listedBackup->filename }}">
                                            {{ $listedBackup->filename }}
                                        </span>
                                    </span>

                                    @if ($listedBackup->error)
                                        <span class="dash-row-desc max-w-full text-[var(--d-rose)]" title="{{ $listedBackup->error }}">
                                            {{ $listedBackup->error }}
                                        </span>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$listedBackup->typeColor()">
                                        {{ $listedBackup->typeLabel() }}
                                    </flux:badge>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <flux:badge size="sm" :color="$listedBackup->statusColor()">
                                        {{ $listedBackup->statusLabel() }}
                                    </flux:badge>
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedBackup->humanSize() }}
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedBackup->created_at?->format('d M Y H:i') }}
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($listedBackup->isSuccessful())
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="arrow-down-tray"
                                                :href="route('admin.backups.download', $listedBackup)"
                                                :aria-label="__('Unduh :file', ['file' => $listedBackup->filename])"
                                            />
                                        @endif

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-[var(--d-rose)]"
                                            wire:click="confirmDelete({{ $listedBackup->id }})"
                                            :aria-label="__('Hapus :file', ['file' => $listedBackup->filename])"
                                        />
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="7">
                                    <p class="dash-row-desc py-4">{{ __('Belum ada backup.') }}</p>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </section>
        </div>

        <flux:modal name="backup-delete" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Hapus backup') }}</flux:heading>

                <p class="dash-row-desc">
                    {{ __('File backup :label akan dihapus permanen. Lanjutkan?', ['label' => $this->deletingLabel()]) }}
                </p>

                <div class="flex items-center justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('backup-delete').close()">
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
