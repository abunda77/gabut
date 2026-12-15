<?php

use App\Models\Permission;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Izin')] class extends Component {
    use WithPagination;

    public string $search = '';

    public ?int $editingPermissionId = null;

    public string $name = '';
    public string $label = '';
    public string $description = '';

    public ?int $deletingPermissionId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, Permission>
     */
    #[Computed]
    public function permissions(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Permission::query()
            ->withCount('roles')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->search)).'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('label', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->orderBy('id')
            ->paginate(10);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editingPermissionId = null;

        Flux::modal('permission-form')->show();
    }

    public function edit(int $permissionId): void
    {
        $permission = Permission::query()->findOrFail($permissionId);

        $this->resetForm();
        $this->editingPermissionId = $permission->id;
        $this->name = $permission->name;
        $this->label = $permission->label;
        $this->description = $permission->description ?? '';

        Flux::modal('permission-form')->show();
    }

    public function save(): void
    {
        $permission = $this->editingPermissionId !== null
            ? Permission::query()->findOrFail($this->editingPermissionId)
            : null;

        $this->name = str($this->name)->trim()->lower()->replace(' ', '.')->toString();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_.]+$/', Rule::unique('permissions', 'name')->ignore($permission?->id)],
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'label' => $validated['label'],
            'description' => $validated['description'] ?: null,
        ];

        if ($permission === null) {
            $permission = Permission::query()->create($attributes);
        } else {
            $permission->fill($attributes)->save();
        }

        $this->resetForm();
        $this->editingPermissionId = null;
        Flux::modal('permission-form')->close();
        Flux::toast(variant: 'success', text: $permission->wasRecentlyCreated ? __('Izin dibuat.') : __('Izin diperbarui.'));
    }

    public function confirmDelete(int $permissionId): void
    {
        $this->deletingPermissionId = $permissionId;

        Flux::modal('permission-delete')->show();
    }

    public function delete(): void
    {
        if ($this->deletingPermissionId === null) {
            return;
        }

        Permission::query()->findOrFail($this->deletingPermissionId)->delete();

        $this->deletingPermissionId = null;
        Flux::modal('permission-delete')->close();
        Flux::toast(variant: 'success', text: __('Izin dihapus.'));
    }

    public function resetForm(): void
    {
        $this->reset(['name', 'label', 'description']);
        $this->resetValidation();
    }

    public function deletingPermissionLabel(): string
    {
        return $this->deletingPermissionId !== null
            ? (string) Permission::query()->whereKey($this->deletingPermissionId)->value('label')
            : '';
    }
}; ?>

<section class="w-full">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <header class="grid gap-4">
                <p class="dash-meta">{{ __('Panel admin') }}</p>

                <h1 class="dash-title">{{ __('Izin') }}</h1>

                <p class="dash-lede">
                    {{ __('Daftar izin yang bisa dipasangkan ke peran pengguna.') }}
                </p>
            </header>

            <section class="dash-panel p-2" aria-labelledby="permissions-table-title">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-2">
                    <h2 id="permissions-table-title" class="dash-panel-title">{{ __('Daftar izin') }}</h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            type="search"
                            :placeholder="__('Cari izin...')"
                            icon="magnifying-glass"
                            class="w-full sm:w-64"
                        />

                        <flux:button variant="primary" icon="plus" wire:click="create">
                            {{ __('Tambah izin') }}
                        </flux:button>
                    </div>
                </div>

                <flux:table :paginate="$this->permissions" class="border-t border-[var(--d-rule)]">
                    <flux:table.columns>
                        <flux:table.column>{{ __('Izin') }}</flux:table.column>
                        <flux:table.column>{{ __('Kode') }}</flux:table.column>
                        <flux:table.column>{{ __('Dipakai peran') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Aksi') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->permissions as $listedPermission)
                            <flux:table.row :key="$listedPermission->id">
                                <flux:table.cell>
                                    <span class="dash-row-title">{{ $listedPermission->label }}</span>
                                    <span class="dash-row-desc">{{ $listedPermission->description }}</span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="dash-status">{{ $listedPermission->name }}</span>
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedPermission->roles_count }}
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil"
                                            wire:click="edit({{ $listedPermission->id }})"
                                        >
                                            {{ __('Ubah') }}
                                        </flux:button>

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-[var(--d-rose)]"
                                            wire:click="confirmDelete({{ $listedPermission->id }})"
                                        >
                                            {{ __('Hapus') }}
                                        </flux:button>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4">
                                    <p class="dash-row-desc py-4">{{ __('Tidak ada izin yang cocok.') }}</p>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </section>
        </div>

        <flux:modal name="permission-form" class="w-full max-w-lg">
            <form wire:submit="save" class="space-y-5">
                <flux:heading level="2">
                    {{ $editingPermissionId !== null ? __('Ubah izin') : __('Tambah izin') }}
                </flux:heading>

                <flux:input wire:model="label" :label="__('Nama izin')" type="text" required />

                <flux:input
                    wire:model="name"
                    :label="__('Kode')"
                    type="text"
                    required
                    :placeholder="__('contoh: users.manage')"
                    :description="__('Huruf kecil, angka, titik, dan garis bawah.')"
                />

                <flux:input wire:model="description" :label="__('Deskripsi')" type="text" />

                <div class="flex items-center justify-end gap-2 pt-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('permission-form').close()">
                        {{ __('Batal') }}
                    </flux:button>

                    <flux:button variant="primary" type="submit">
                        {{ __('Simpan') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="permission-delete" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Hapus izin') }}</flux:heading>

                <p class="dash-row-desc">
                    {{ __('Izin :label akan dihapus dari semua peran. Lanjutkan?', ['label' => $this->deletingPermissionLabel()]) }}
                </p>

                <div class="flex items-center justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('permission-delete').close()">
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
