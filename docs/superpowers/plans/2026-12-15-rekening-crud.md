# Rekening CRUD Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Model `Rekening` dengan 17 field nasabah (termasuk multi-upload gambar) plus halaman Livewire/Flux table CRUD di dashboard.

**Architecture:** Satu migration + model `Rekening` dengan relasi `hasMany` ke `RekeningImage` (multi-upload), satu halaman Livewire single-file `resources/views/pages/⚡rekening.blade.php` mengikuti pola `pages/admin/⚡users.blade.php` (Flux table + modal form + modal hapus), route `Route::livewire('rekening', ...)` di grup `auth,verified,can:rekening.manage`, dan permission `rekening.manage` di `RolePermissionSeeder`.

**Tech Stack:** Laravel 13, Livewire 4 single-file components, Flux UI 2, PHPUnit, SQLite in-memory untuk test.

**Spec:** `docs/superpowers/specs/2026-12-15-rekening-crud-design.md`

## Global Constraints

- PHP 8.3, Laravel 13.46, Livewire 4.4, Flux 2.13 (versi terpasang, jangan tambah dependency).
- Semua kontrol struktur pakai kurung kurawal; return type & type hint eksplisit; PHP 8 constructor property promotion.
- Livewire single-file component: file diawali `<?php ... ?>`, deklarasi `new #[Title('Rekening')] class extends Component { ... }`, lalu markdown `<section class="w-full"><div class="dash">...` dengan layout via `Route::livewire` + `x-layouts::app`.
- Otorisasi memakai permission `rekening.manage` (gate `can:rekening.manage` di route + `authorize('rekening.manage')` di aksi Livewire). Super admin otomatis lolos lewat `Gate::before` di `AppServiceProvider`.
- Gambar disimpan di disk `public` (`FILESYSTEM_DISK` default `local` untuk disk lain; upload rekening eksplisit memakai `->store('rekening', 'public')`).
- Jalankan `vendor/bin/pint --dirty --format agent` setelah perubahan PHP.
- Test dengan `php artisan test --compact`, PHPUnit, `RefreshDatabase`.

## Review Focus

- Upload batch beberapa gambar sekaligus: harus tersimpan semua file (bukan hanya file pertama) dan semua baris `rekening_images` berelasi benar.
- Edit tanpa memilih gambar baru tidak boleh menghapus gambar lama.
- Hapus rekening harus menghapus file gambar fisik + baris `rekening_images` (tidak meninggalkan orphan).
- User tanpa permission `rekening.manage` ditolak (403 di route, dan aksi Livewire diblokir).
- Nilai `password_email` tidak boleh muncul mentah di HTML listing (terenkripsi di DB, masked di tampilan).

---

### Task 1: Migration + model + factory Rekening dan RekeningImage

**Files:**
- Create: `database/migrations/2026_12_15_070000_create_rekening_table.php` (via `php artisan make:migration --no-interaction`)
- Create: `database/migrations/2026_12_15_070001_create_rekening_images_table.php`
- Create: `app/Models/Rekening.php` (via `php artisan make:model Rekening --factory --no-interaction`)
- Create: `app/Models/RekeningImage.php`
- Create: `database/factories/RekeningFactory.php`
- Test: `tests/Feature/RekeningModelTest.php`

**Interfaces:**
- Produces:
  - `App\Models\Rekening` — fillable: `jenis_rekening`, `no_grup`, `bank`, `nama_nasabah`, `sub_agent`, `nomor_handphone`, `nomor_rekening`, `nomor_kartu_atm`, `valid_thru`, `jenis_kartu_atm`, `cabang_bank`, `alamat_email`, `password_email`, `username_mbanking`, `ibu_kandung`. Cast: `valid_thru` => `date`, `password_email` => `encrypted`. Relasi `images(): HasMany<RekeningImage>`.
  - `App\Models\RekeningImage` — fillable: `rekening_id`, `path`. Relasi `rekening(): BelongsTo<Rekening>`.
  - `App\Models\Rekening::JENIS_PERSONAL = 'personal'`, `->JENIS_PT = 'pt'`.
  - `RekeningFactory` default state memakai `fake()`; state `personal()` dan `pt()`.

- [ ] **Step 1: Buat file migration/model/factory lewat artisan**

```bash
php artisan make:model Rekening --factory --no-interaction
php artisan make:model RekeningImage --no-interaction
php artisan make:migration create_rekening_table --no-interaction
php artisan make:migration create_rekening_images_table --no-interaction
```

- [ ] **Step 2: Tulis skema migration**

`create_rekening_table` — `id`, `jenis_rekening` string(20) default `personal`, `no_grup` string nullable, `bank` string, `nama_nasabah` string, `sub_agent` string nullable, `nomor_handphone` string nullable, `nomor_rekening` string, `nomor_kartu_atm` string nullable, `valid_thru` string(7) nullable (format MM/YY), `jenis_kartu_atm` string nullable, `cabang_bank` string nullable, `alamat_email` string nullable, `password_email` text nullable, `username_mbanking` string nullable, `ibu_kandung` string nullable, timestamps.

`create_rekening_images_table` — `id`, `rekening_id` foreignId constrained cascadeOnDelete, `path` string, timestamps.

- [ ] **Step 3: Tulis test yang gagal**

```php
// tests/Feature/RekeningModelTest.php
public function test_rekening_encrypts_password_email_and_casts_valid_thru(): void
{
    $rekening = Rekening::factory()->create([
        'password_email' => 'rahasia123',
        'valid_thru' => '12/28',
    ]);

    $this->assertSame('rahasia123', $rekening->fresh()->password_email);
    $this->assertNotSame('rahasia123', DB::table('rekening')->where('id', $rekening->id)->value('password_email'));
    $this->assertSame('12/28', $rekening->fresh()->valid_thru->format('m/y'));
}

public function test_rekening_has_many_images(): void
{
    $rekening = Rekening::factory()->create();
    RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => 'rekening/a.jpg']);
    RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => 'rekening/b.jpg']);

    $this->assertCount(2, $rekening->images()->get());
}
```

- [ ] **Step 4: Jalankan test, pastikan gagal karena model belum diisi**
- [ ] **Step 5: Implementasi model + factory, jalankan `php artisan test --compact tests/Feature/RekeningModelTest.php` sampai hijau**
- [ ] **Step 6: Commit**

### Task 2: Halaman Livewire CRUD Rekening (table, form modal, multi-upload gambar, hapus)

**Files:**
- Create: `resources/views/pages/⚡rekening.blade.php`
- Modify: `routes/web.php` (tambah grup route)
- Modify: `resources/views/layouts/app/sidebar.blade.php` (menu Rekening di bawah Platform)
- Modify: `database/seeders/RolePermissionSeeder.php` (tambah permission `rekening.manage`)
- Test: `tests/Feature/RekeningManagementTest.php`

**Interfaces:**
- Consumes: `App\Models\Rekening`, `App\Models\RekeningImage`, `App\Models\User::hasPermission(string)`.
- Produces: route name `rekening.index` (path `/rekening`), Livewire component name `pages::rekening`.

- [ ] **Step 1: Tambah permission `rekening.manage` di `RolePermissionSeeder::PERMISSIONS`**
  label: `Kelola rekening`, description: `Menambah, mengubah, dan menghapus data rekening nasabah.`

- [ ] **Step 2: Tambah route di `routes/web.php`**

```php
Route::middleware(['auth', 'verified', 'can:rekening.manage'])->group(function () {
    Route::livewire('rekening', 'pages::rekening')->name('rekening.index');
});
```

- [ ] **Step 3: Tulis test yang gagal di `tests/Feature/RekeningManagementTest.php`**
  - `test_user_with_permission_can_view_rekening_list` — user dengan role ber-permission `rekening.manage`, buat Rekening bernama nasabah 'Budi Santoso', GET `route('rekening.index')` → ok + lihat nama.
  - `test_user_without_permission_cannot_reach_rekening_page` — user biasa → 403.
  - `test_user_can_create_a_rekening_with_multiple_images` — `Storage::fake('public')`, `Livewire::test('pages::rekening')->set(...)->set('newImages', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')])->call('save')->assertHasNoErrors()`; assert DB punya 1 rekening + 2 `rekening_images`, dan 2 file ada di disk `public/rekening`.
  - `test_editing_without_new_images_keeps_existing_images` — record dengan 1 gambar, `call('edit', id)`, ubah `nama_nasabah`, `call('save')`; assert jumlah gambar tetap 1 dan file lama masih ada.
  - `test_rekening_can_be_deleted_with_its_images` — `Storage::fake('public')`, `call('confirmDelete', id)`, `call('delete')`; assert DB kosong dan file terhapus.

- [ ] **Step 4: Jalankan test, pastikan gagal**
- [ ] **Step 5: Implementasi komponen `⚡rekening.blade.php`**
  Pola sama dengan `pages/admin/⚡users.blade.php`:
  - Properti: `$search`, `$editingRekeningId`, semua field string, `$newImages = []` (array upload), `$deletingRekeningId`.
  - `#[Computed] rekenings()` — `Rekening::query()->withCount('images')->when(search, ...)->orderBy('id')->paginate(10)`; pencarian pada `nama_nasabah`, `nomor_rekening`, `bank`, `no_grup`.
  - `create()`, `edit(int $rekeningId)` (memuat field; tidak memuat password ke layar plaintext tampilan tabel), `save()`: validasi (`jenis_rekening` in personal/pt required; `bank`, `nama_nasabah`, `nomor_rekening` required string max 255; field lain nullable string; `valid_thru` nullable regex `^\d{2}/\d{2}$`; `newImages` array, `newImages.*` image max 5120). Setelah create/update, untuk tiap `newImages` → `->store('rekening', 'public')` lalu buat baris `RekeningImage`. Tutup modal, toast.
  - `confirmDelete(int)`, `delete()`: hapus file tiap `images` via `Storage::disk('public')->delete($path)`, lalu `$rekening->delete()` (cascade baris gambar).
  - View: header `Rekening`, panel dengan search input + tombol `Tambah rekening`, `flux:table` kolom: Nasabah (nama + bank), Jenis, No. Rekening, No. Grup, Sub-Agent, HP, Gambar (badge jumlah), Aksi (Ubah/Hapus). Modal form dengan semua field (select jenis via `flux:select`, `flux:input` untuk sisanya, `flux:textarea` untuk alamat? tidak—string), input file `type="file" multiple wire:model="newImages"`; modal konfirmasi hapus.
  - Di `mount()` dan setiap aksi panggil `$this->authorize('rekening.manage')` (atau `authorize` di aksi utama) agar aksi Livewire juga terkunci.

- [ ] **Step 6: Tambah menu sidebar Rekening** (di bawah Platform, setelah Dashboard) dengan `@can('rekening.manage')` dan `route('rekening.index')`.
- [ ] **Step 7: Jalankan `php artisan test --compact tests/Feature/RekeningManagementTest.php` sampai hijau**
- [ ] **Step 8: Commit**

### Task 3: Verifikasi akhir

- [ ] **Step 1: `php artisan migrate --no-interaction`** (MySQL dev) atau pastikan migration sukses
- [ ] **Step 2: `vendor/bin/pint --dirty --format agent`**
- [ ] **Step 3: `php artisan test --compact`** seluruh suite hijau
- [ ] **Step 4: `php artisan storage:link --no-interaction`** agar gambar bisa diakses publik
- [ ] **Step 5: Commit**
