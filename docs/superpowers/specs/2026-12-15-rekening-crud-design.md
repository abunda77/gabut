# Rekening CRUD — Design

**Tanggal:** 2026-12-15

## Intent
Menyimpan data rekening nasabah (Personal/PT) lengkap dengan kredensial email dan gambar pendukung, lalu mengelolanya lewat tabel CRUD di dashboard.

## Goals
- Model `Rekening` dengan field: Jenis Rekening (Personal/PT), No. Grup, Bank, Nama Nasabah, Sub-Agent, Nomor handphone, Nomor rekening, Nomor kartu ATM, Valid/Thru, Jenis kartu ATM, Cabang Bank, Alamat email, Password email, Username M-Banking, Ibu kandung, Image (multi upload).
- Halaman dashboard berupa tabel dengan aksi add/edit/delete.
- Multi-upload gambar per rekening.

## Non-goals
- Tidak ada integrasi bank/API eksternal.
- Tidak ada enkripsi file gambar.
- Tidak ada export/import.

## Approaches
1. **Livewire single-file page + Flux table (dipilih)** — konsisten dengan `pages/admin/⚡users.blade.php` di proyek ini; CRUD, modal, search, pagination siap pakai. Trade-off: satu file ~400 baris.
2. **Controller + Blade resource** — butuh view terpisah dan routing resource; menyimpang dari konvensi proyek.
3. **Filament resource** — tidak terpasang di proyek; menambah dependency.

## Decisions (dari pengguna)
- Image: **multi-upload** dalam satu form rekening → relasi `Rekening hasMany RekeningImage`, file di disk `public` folder `rekening`.
- Akses: **semua user login** boleh CRUD **selama punya role/permission** → permission baru `rekening.manage` (route `can:rekening.manage`, aksi Livewire authorize). Super admin otomatis lolos via `Gate::before`.

## Detail teknis (panggilan builder)
- `password_email` di-cast `encrypted` (data sensitif), `valid_thru` string `MM/YY` nullable.
- Pencarian pada nama nasabah, nomor rekening, bank, no. grup; pagination 10.
- Hapus rekening menghapus file gambar di storage + baris `rekening_images` (cascade).
- Menu sidebar "Rekening" di bawah Dashboard, dibungkus `@can('rekening.manage')`.

## Yang tersisa untuk builder
- Detail tata letak kolom tabel & modal (ikuti pola halaman Admin).
- Nama kolom DB final (lihat plan).
