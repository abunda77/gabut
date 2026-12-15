<?php

use App\Models\Role;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pengguna')] class extends Component {
    use WithPagination;

    public string $search = '';

    public ?int $editingUserId = null;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $verified = false;

    /** @var array<int, int|string> */
    public array $selectedRoles = [];

    public ?int $deletingUserId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return User::query()
            ->with('roles')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->search)).'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('id')
            ->paginate(10);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Role>
     */
    #[Computed]
    public function roles(): \Illuminate\Support\Collection
    {
        return Role::query()->orderBy('label')->get();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editingUserId = null;

        Flux::modal('user-form')->show();
    }

    public function edit(int $userId): void
    {
        $user = User::query()->with('roles')->findOrFail($userId);

        $this->resetForm();
        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->verified = $user->email_verified_at !== null;
        $this->selectedRoles = $user->roles->pluck('id')->all();

        Flux::modal('user-form')->show();
    }

    public function save(): void
    {
        $user = $this->editingUserId !== null
            ? User::query()->findOrFail($this->editingUserId)
            : null;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => $user === null
                ? ['required', 'string', 'confirmed', Password::defaults()]
                : ['nullable', 'string', 'confirmed', Password::defaults()],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['integer', Rule::exists('roles', 'id')],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($this->verified !== ($user?->email_verified_at !== null)) {
            $attributes['email_verified_at'] = $this->verified ? now() : null;
        }

        if (filled($this->password)) {
            $attributes['password'] = Hash::make($this->password);
        }

        if ($user === null) {
            $user = User::query()->create($attributes);
        } else {
            $user->fill($attributes)->save();
        }

        // Never let an admin strip their own access mid-session by accident.
        $roles = array_map('intval', $this->selectedRoles);
        $user->roles()->sync($roles);

        $this->resetForm();
        $this->editingUserId = null;
        Flux::modal('user-form')->close();
        Flux::toast(variant: 'success', text: $user->wasRecentlyCreated ? __('Pengguna dibuat.') : __('Pengguna diperbarui.'));
    }

    public function confirmDelete(int $userId): void
    {
        $this->deletingUserId = $userId;

        Flux::modal('user-delete')->show();
    }

    public function delete(): void
    {
        if ($this->deletingUserId === null) {
            return;
        }

        if ($this->deletingUserId === Auth::id()) {
            Flux::modal('user-delete')->close();
            $this->deletingUserId = null;

            Flux::toast(variant: 'danger', text: __('Tidak bisa menghapus akun yang sedang dipakai.'));

            return;
        }

        User::query()->findOrFail($this->deletingUserId)->delete();

        $this->deletingUserId = null;
        Flux::modal('user-delete')->close();
        Flux::toast(variant: 'success', text: __('Pengguna dihapus.'));
    }

    public function resetForm(): void
    {
        $this->reset(['name', 'email', 'password', 'password_confirmation', 'verified', 'selectedRoles']);
        $this->resetValidation();
    }

    public function deletingUserName(): string
    {
        return $this->deletingUserId !== null
            ? (string) User::query()->whereKey($this->deletingUserId)->value('name')
            : '';
    }
}; ?>

<section class="w-full">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
            <header class="grid gap-4">
                <p class="dash-meta">{{ __('Panel admin') }}</p>

                <h1 class="dash-title">{{ __('Pengguna') }}</h1>

                <p class="dash-lede">
                    {{ __('Kelola akun, peran, dan izin pengguna dari satu tempat.') }}
                </p>
            </header>

            <section class="dash-panel p-2" aria-labelledby="users-table-title">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4 pb-2">
                    <h2 id="users-table-title" class="dash-panel-title">{{ __('Daftar pengguna') }}</h2>

                    <div class="flex flex-wrap items-center gap-2">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            type="search"
                            :placeholder="__('Cari nama atau email...')"
                            icon="magnifying-glass"
                            class="w-full sm:w-64"
                        />

                        <flux:button variant="primary" icon="plus" wire:click="create">
                            {{ __('Tambah pengguna') }}
                        </flux:button>
                    </div>
                </div>

                <flux:table :paginate="$this->users" class="border-t border-[var(--d-rule)]">
                    <flux:table.columns>
                        <flux:table.column>{{ __('Nama') }}</flux:table.column>
                        <flux:table.column>{{ __('Email') }}</flux:table.column>
                        <flux:table.column>{{ __('Peran') }}</flux:table.column>
                        <flux:table.column>{{ __('Verifikasi') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Aksi') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->users as $listedUser)
                            <flux:table.row :key="$listedUser->id">
                                <flux:table.cell class="font-medium text-[var(--d-ink)]">
                                    {{ $listedUser->name }}
                                </flux:table.cell>

                                <flux:table.cell class="text-[var(--d-muted)]">
                                    {{ $listedUser->email }}
                                </flux:table.cell>

                                <flux:table.cell>
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse ($listedUser->roles as $role)
                                            <span class="dash-status dash-status--jade">{{ $role->label }}</span>
                                        @empty
                                            <span class="dash-status">{{ __('Tanpa peran') }}</span>
                                        @endforelse
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span @class([
                                        'dash-status',
                                        'dash-status--jade' => $listedUser->email_verified_at !== null,
                                        'dash-status--amber' => $listedUser->email_verified_at === null,
                                    ])>
                                        {{ $listedUser->email_verified_at !== null ? __('Terverifikasi') : __('Belum') }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell align="end">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="pencil"
                                            wire:click="edit({{ $listedUser->id }})"
                                            :aria-label="__('Ubah :name', ['name' => $listedUser->name])"
                                        >
                                            {{ __('Ubah') }}
                                        </flux:button>

                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="trash"
                                            class="text-[var(--d-rose)]"
                                            wire:click="confirmDelete({{ $listedUser->id }})"
                                            :aria-label="__('Hapus :name', ['name' => $listedUser->name])"
                                        >
                                            {{ __('Hapus') }}
                                        </flux:button>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="5">
                                    <p class="dash-row-desc py-4">{{ __('Tidak ada pengguna yang cocok.') }}</p>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </section>
        </div>

        <flux:modal name="user-form" class="w-full max-w-lg" :dismissible="true">
            <form wire:submit="save" class="space-y-5">
                <flux:heading level="2">
                    {{ $editingUserId !== null ? __('Ubah pengguna') : __('Tambah pengguna') }}
                </flux:heading>

                <flux:input wire:model="name" :label="__('Nama')" type="text" required />

                <flux:input wire:model="email" :label="__('Email')" type="email" required />

                <flux:input
                    wire:model="password"
                    :label="__('Kata sandi')"
                    type="password"
                    :placeholder="$editingUserId !== null ? __('Kosongkan jika tidak diubah') : ''"
                    autocomplete="new-password"
                />

                <flux:input
                    wire:model="password_confirmation"
                    :label="__('Ulangi kata sandi')"
                    type="password"
                    autocomplete="new-password"
                />

                <flux:switch wire:model="verified" :label="__('Email terverifikasi')" />

                <fieldset>
                    <legend class="dash-meta mb-2">{{ __('Peran') }}</legend>

                    <div class="flex flex-wrap gap-2">
                        @forelse ($this->roles as $role)
                            <label class="dash-role-option">
                                <input
                                    type="checkbox"
                                    value="{{ $role->id }}"
                                    wire:model="selectedRoles"
                                    class="accent-[var(--d-jade)]"
                                />
                                <span>{{ $role->label }}</span>
                            </label>
                        @empty
                            <p class="dash-row-desc">{{ __('Belum ada peran. Buat dulu di menu Peran.') }}</p>
                        @endforelse
                    </div>
                </fieldset>

                @error('selectedRoles.*')
                    <p class="dash-status dash-status--rose">{{ $message }}</p>
                @enderror

                <div class="flex items-center justify-end gap-2 pt-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('user-form').close()">
                        {{ __('Batal') }}
                    </flux:button>

                    <flux:button variant="primary" type="submit">
                        {{ __('Simpan') }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="user-delete" class="w-full max-w-md">
            <div class="space-y-5">
                <flux:heading level="2">{{ __('Hapus pengguna') }}</flux:heading>

                <p class="dash-row-desc">
                    {{ __('Pengguna :name akan dihapus permanen. Lanjutkan?', ['name' => $this->deletingUserName()]) }}
                </p>

                <div class="flex items-center justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('user-delete').close()">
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
