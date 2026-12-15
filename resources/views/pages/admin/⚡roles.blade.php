<?php

use App\Models\Permission;
use App\Models\Role;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Peran')] class extends Component {
    use WithPagination;

    public string $search = '';

    public ?int $editingRoleId = null;

    public string $name = '';
    public string $label = '';
    public string $description = '';

    /** @var array<int, int|string> */
    public array $selectedPermissions = [];

    public ?int $deletingRoleId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, Role>
     */
    #[Computed]
    public function roles(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Role::query()
            ->with(['permissions', 'users'])
            ->withCount('users')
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

    /**
     * @return \Illuminate\Support\Collection<int, Permission>
     */
    #[Computed]
    public function permissions(): \Illuminate\Support\Collection
    {
        return Permission::query()->orderBy('label')->get();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editingRoleId = null;

        Flux::modal('role-form')->show();
    }

    public function edit(int $roleId): void
    {
        $role = Role::query()->with('permissions')->findOrFail($roleId);

        $this->resetForm();
        $this->editingRoleId = $role->id;
        $this->name = $role->name;
        $this->label = $role->label;
        $this->description = $role->description ?? '';
        $this->selectedPermissions = $role->permissions->pluck('id')->all();

        Flux::modal('role-form')->show();
    }

    public function save(): void
    {
        $role = $this->editingRoleId !== null
            ? Role::query()->findOrFail($this->editingRoleId)
            : null;

        $this->name = str($this->name)->trim()->lower()->replace(' ', '_')->toString();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/', Rule::unique('roles', 'name')->ignore($role?->id)],
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ]);

        if ($role?->name === Role::SUPER_ADMIN && $validated['name'] !== Role::SUPER_ADMIN) {
            $this->addError('name', __('Nama peran super admin tidak boleh diubah.'));

            return;
        }

        $attributes = [
            'name' => $validated['name'],
            'label' => $validated['label'],
            'description' => $validated['description'] ?: null,
        ];

        if ($role === null) {
            $role = Role::query()->create($attributes);
        } else {
            $role->fill($attributes)->save();
        }

        if ($role->name === Role::SUPER_ADMIN) {
            // Super admin always holds every permission; only non-admin roles are edited here.
            $role->permissions()->sync($this->permissions->pluck('id')->all());
        } else {
            $role->permissions()->sync(array_map('intval', $this->selectedPermissions));
        }

        $this->resetForm();
        $this->editingRoleId = null;
        Flux::modal('role-form')->close();
        Flux::toast(variant: 'success', text: $role->wasRecentlyCreated ? __('Peran dibuat.') : __('Peran diperbarui.'));
    }

    public function confirmDelete(int $roleId): void
    {
        $this->deletingRoleId = $roleId;

        Flux::modal('role-delete')->show();
    }

    public function delete(): void
    {
        if ($this->deletingRoleId === null) {
            return;
        }

        $role = Role::query()->findOrFail($this->deletingRoleId);

        if ($role->name === Role::SUPER_ADMIN) {
            Flux::modal('role-delete')->close();
            $this->deletingRoleId = null;

            Flux::toast(variant: 'danger', text: __('Peran super admin tidak bisa dihapus.'));

            return;
        }

        $role->delete();

        $this->deletingRoleId = null;
        Flux::modal('role-delete')->close();
        Flux::toast(variant: 'success', text: __('Peran dihapus.'));
    }

    public function resetForm(): void
    {
        $this->reset(['name', 'label', 'description', 'selectedPermissions']);
        $this->resetValidation();
    }

    public function deletingRoleLabel(): string
    {
        return $this->deletingRoleId !== null
            ? (string) Role::query()->whereKey($this->deletingRoleId)->value('label')
            : '';
    }
}; ?>

<section class="w-full">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <header class="grid gap-4">
                <p class="dash-meta">{{ __('Panel admin') }}</p>

                <h1 class="dash-title">{{ __('Peran') }}</h1>

                <p class="dash-lede">
                    {{ __('Kelompokkan izin ke dalam peran yang bisa dipasang ke pengguna.') }}
                </p>
            </header>

            <section class="dash-panel p-2" aria-labelledby="roles-table-title">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-2">
                    <h2 id="roles-table-title" class="dash-panel-title">{{ __('Daftar peran') }}</h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            type="search"
                            :placeholder="__('Cari peran...')"
                            icon="magnifying-glass"
                            class="w-full sm:w-64"
                        />

                        <flux:button variant="primary" icon="plus" wire:click="create">
                            {{ __('Tambah peran') }}
                        </flux:button>
                    </div>
                </div>

                <flux:table :paginate="$this->roles" class="border-t border-[var(--d-rule)]">
                    <flux:table.columns>
                        <flux:table.column>{{ __('Peran') }}</flux:table.column>
                        <flux:table.column>{{ __('Kode') }}</flux:table.column>
                        <flux:table.column>{{ __('Izin') }}</flux:table.column>
                        <flux:table.column>{{ __('Pengguna') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Aksi') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->roles as $listedRole)
                            <flux:table.row :key="$listedRole->id">
                                <flux:table.cell>
                                    <span class="dash-row-title">{{ $listedRole->label }}</span>
                                    <span class="dash-row-desc">{{ $listedRole->description }}</span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="dash-status">{{ $listedRole->name }}</span>
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedRole->permissions_count ?? $listedRole->permissions->count() }}
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedRole->users_count }}
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil"
                                            wire:click="edit({{ $listedRole->id }})"
                                        >
                                            {{ __('Ubah') }}
                                        </flux:button>

                                        @unless ($listedRole->name === \App\Models\Role::SUPER_ADMIN)
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                icon="trash"
                                                class="text-[var(--d-rose)]"
                                                wire:click="confirmDelete({{ $listedRole->id }})"
                                            >
                                                {{ __('Hapus') }}
                                            </flux:button>
                                        @endunless
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="5">
                                    <p class="dash-row-desc py-4">{{ __('Tidak ada peran yang cocok.') }}</p>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </section>
        </div>

        <flux:modal name="role-form" class="w-full max-w-lg">
            <form wire:submit="save" class="space-y-5">
                <flux:heading level="2">
                    {{ $editingRoleId !== null ? __('Ubah peran') : __('Tambah peran') }}
                </flux:heading>

                <flux:input wire:model="label" :label="__('Nama peran')" type="text" required />

                <flux:input
                    wire:model="name"
                    :label="__('Kode')"
                    type="text"
                    required
                    :placeholder="__('contoh: operator')"
                    :description="__('Huruf kecil, angka, dan garis bawah.')"
                />

                <flux:input wire:model="description" :label="__('Deskripsi')" type="text" />

                <fieldset>
                    <legend class="dash-meta mb-2">{{ __('Izin') }}</legend>

                    <div class="flex flex-col gap-2">
                        @forelse ($this->permissions as $permission)
                            <label class="dash-role-option">
                                <input
                                    type="checkbox"
                                    value="{{ $permission->id }}"
                                    wire:model="selectedPermissions"
                                    class="accent-[var(--d-jade)]"
                                    @disabled($editingRoleId !== null && $name === \App\Models\Role::SUPER_ADMIN)
                                />
                                <span>{{ $permission->label }}</span>
                                <span class="dash-meta">{{ $permission->name }}</span>
                            </label>
                        @empty
                            <p class="dash-row-desc">{{ __('Belum ada izin. Buat dulu di menu Izin.') }}</p>
                        @endforelse
                    </div>
                </fieldset>

                @error('selectedPermissions.*')
                    <p class="dash-status dash-status--rose">{{ $message }}</p>
                @enderror

                <div class="flex items-center justify-end gap-2 pt-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('role-form').close()">
                        {{ __('Batal') }}
                    </flux:button>

                    <flux:button variant="primary" type="submit">
                        {{ __('Simpan') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="role-delete" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Hapus peran') }}</flux:heading>

                <p class="dash-row-desc">
                    {{ __('Peran :label akan dihapus dan dilepas dari semua pengguna. Lanjutkan?', ['label' => $this->deletingRoleLabel()]) }}
                </p>

                <div class="flex items-center justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('role-delete').close()">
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
