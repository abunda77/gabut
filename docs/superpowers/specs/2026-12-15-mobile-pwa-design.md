# Mobile PWA — Design

**Tanggal:** 2026-12-15

## Intent

Memberi pengguna HP versi ringan dan cepat dari lima layar inti (landing, login, dashboard, rekening, profil) yang bisa dipasang sebagai PWA, tanpa mengubah sedikit pun tampilan desktop. Nuansa gelap-terminal yang misterius tetap ada, tapi ornamen berat dipangkas.

## Goals

- Lima layar mobile: `/`, `/login`, `/dashboard`, `/rekening` (CRUD penuh termasuk multi-gambar), `/settings/profile` (ubah nama/email + kirim ulang verifikasi).
- Tampilan mobile adalah Blade biasa tanpa Flux dan tanpa Livewire, CSS tipis sendiri, ikon SVG inline, tanpa web font (monospace sistem), tanpa framework JS.
- Bottom bar statis di layar terautentikasi dengan menu: Home · Rekening · Profil.
- Terdeteksi di server lewat User-Agent; HP dapat versi mobile, desktop tetap seperti sekarang; ada jalan keluar `?desktop=1`.
- Installable PWA: manifest, ikon 192/512/maskable, service worker, halaman offline.
- Aturan validasi + penanganan gambar Rekening diangkat ke kelas bersama; desktop dan mobile memakai satu sumber logika.

## Non-goals

- Tidak ada versi mobile untuk admin, `settings/appearance`, `settings/security`, lupa/reset password, register, verifikasi email, konfirmasi password — dari HP halaman itu tampil versi desktop biasa.
- Tidak ada cache HTML terautentikasi, offline data, push notification, background sync.
- Tidak ada perubahan perilaku/tampilan desktop (refactor hanya memindahkan kode, bukan mengubahnya).
- Tidak ada dependency baru sama sekali (deteksi UA pakai regex sendiri; PWA pakai file statis).

## Constraints

- Laravel 13, PHP 8.3, Livewire 4, Flux 2, Fortify, Tailwind 4 lewat vite-plus.
- Permission `rekening.manage` sudah ada; route `rekening.index` desktop adalah komponen Livewire penuh (`resources/views/pages/⚡rekening.blade.php`) dengan aturan validasi dan penanganan gambar di dalam komponen.
- Route `login` dirender lewat `FortifyServiceProvider` (`Fortify::loginView`).
- Data Rekening sensitif: `password_email` di-cast `encrypted`, gambar di disk `public`/`rekening`.

## Approaches

1. **Middleware pemilih tampilan (dipilih)** — route desktop (termasuk `Route::livewire('rekening', ...)` dan `Route::livewire('settings/profile', ...)`) tidak dibongkar. Middleware mendeteksi HP lalu mendelegasikan ke controller mobile untuk path yang tercakup; non-HP lanjut ke handler desktop. Login dipilih di `FortifyServiceProvider`. Trade-off: satu lapisan `if` implisit di tengah route; perlu map route → controller mobile yang jelas. Keuntungan: desktop nyaris tidak tersentuh, URL sama untuk kedua versi.
2. **Controller sendiri per halaman** — `GET /rekening` jadi controller biasa yang memilih view. Lebih eksplisit, tapi route Livewire desktop harus dibongkar dan dirakit ulang. Ditolak.
3. **URL terpisah `/m/...`** — paling sederhana, desktop nol risiko, tapi URL jadi beda (bookmark, redirect setelah login, `start_url` PWA) — melawan keputusan "satu URL, deteksi server". Ditolak.

Logika Rekening: **(i) kelas aturan bersama (dipilih)** — aturan validasi 15 field jadi trait/kelas bersama dan penanganan gambar jadi action kecil; komponen desktop dan controller mobile sama-sama memakainya. Trade-off: menyentuh komponen desktop sedikit. (ii) duplikat di mobile ditolak karena dua aturan bisa melenceng.

PWA: **file statis (dipilih)** — `public/manifest.webmanifest` + `public/sw.js` + ikon PNG. Tanpa paket tambahan.

## Decisions (dari pengguna)

- Versi mobile tampil beda dari desktop, tetap misterius (gelap, monokrom/phosphor, terminal, ASCII skull).
- Deteksi hibrida: UA di server + `?desktop=1` sebagai cookie; tablet dihitung mobile.
- Tanpa Flux/Livewire di lima layar mobile; halaman lain dibuka versi desktop dari HP.
- Dashboard mobile versi ringkas: sapaan, skor kesiapan, cek keamanan, tautan profil/tampilan. Panel Runtime tidak ditampilkan.
- Bottom bar statis: **Home, Rekening, Profil** (Rekening hanya muncul jika user punya `rekening.manage`). Menu admin tetap di desktop.
- Rekening **full CRUD di HP** (daftar, cari, detail, tambah, edit, hapus, upload gambar); tata letak/UX diserahkan ke builder.
- Profil penuh di HP: ubah nama/email + kirim ulang verifikasi email.

## Detail teknis (panggilan builder)

### Deteksi & routing

- `App\Support\MobileDetector` — regex token UA (`Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Windows Phone|Silk|Kindle|PlayBook|webOS`); iPad/tablet = mobile. Menghormati cookie override `gabut_view` (`desktop`/`mobile`).
- Dua middleware, dipisah supaya urutan otorisasi tidak berubah:
  - `ResolveViewport` di grup `web` — baca UA + cookie, dukung `?desktop=1` (set cookie 1 tahun) dan `?mobile=1` (hapus cookie), simpan keputusan di atribut request (`viewport`). Berlaku untuk semua request web supaya override juga bekerja di `/login` milik Fortify.
  - `ServeMobilePage` ditempel paling akhir di middleware route bercakupan (setelah `auth`, `verified`, `can:rekening.manage`) — jika viewport mobile dan request GET, delegasikan ke controller mobile yang dipetakan; selain itu lanjut ke handler desktop. Dengan begitu otorisasi route tetap berjalan sebelum versi mobile dipilih. POST/PUT/PATCH/DELETE tidak pernah dicegat.
- Peta route mobile:
  - `/` → `mobile/landing.blade.php`
  - `/login` → dipilih di `FortifyServiceProvider` (`mobile/auth/login.blade.php`)
  - `/dashboard` → `mobile/dashboard.blade.php`
  - `/rekening` → controller mobile (daftar + cari + paginasi)
  - `/settings/profile` → controller mobile (form nama/email)
- Route aksi mobile (plain POST/PUT/DELETE, tidak bentrok dengan Livewire yang memakai `/livewire/update`):
  - `GET /rekening/create`, `POST /rekening`, `GET /rekening/{rekening}`, `GET /rekening/{rekening}/edit`, `PUT /rekening/{rekening}`, `DELETE /rekening/{rekening}`, `DELETE /rekening/{rekening}/images/{image}`
  - `PUT /settings/profile` (update nama/email), `POST /settings/profile/verification` (kirim ulang verifikasi) — atau memakai route Fortify `verification.send` yang sudah ada bila cocok.
  - Semua route aksi memakai middleware yang sama dengan desktop: `auth`, `verified`, dan `can:rekening.manage` untuk rekening.
- Halaman mobile memuat tautan ke halaman non-mobile (mis. `settings/security`, lupa sandi) apa adanya — deteksi tidak mencegat path itu sehingga tampil desktop.
- Route aksi khusus mobile (`/rekening/create`, `/rekening/{id}`, dst.) dirender dengan layout mobile siapa pun yang membukanya; desktop tidak pernah menautkannya, jadi tidak perlu penjagaan tambahan.
- Salinan teks UI mobile berbahasa Indonesia, konsisten dengan landing dan login yang sudah ada.

### Tampilan & aset mobile

- `resources/views/layouts/mobile.blade.php` — shell: `<html lang="id" class="dark">`, `viewport-fit=cover`, `theme-color` gelap, `<link rel="manifest">`, apple-touch-icon, `@vite('resources/css/mobile.css')` + `resources/js/mobile.js`. Tidak memakai `@fonts`, tanpa `@fluxAppearance`.
- `resources/css/mobile.css` — CSS tulisan tangan dengan custom properties (tanpa `@import 'tailwindcss'` dan tanpa Flux). Token diambil dari palet terminal (`--term-bg: #05070a`, `--term-panel: #0b0f14`, `--term-ink: #f4fbff`, dst.) dan aksen jade/amber/rose/sky/iris dari `--d-*`. Font: `ui-monospace, SFMono-Regular, Menlo, Consolas, monospace`.
- `resources/js/mobile.js` (≤ 2 KB) — registrasi `/sw.js`, tombol "pasang" saat `beforeinstallprompt`, `tampilkan/sembunyikan` sandi, preview gambar sebelum upload. Form tetap berfungsi tanpa JS.
- `resources/views/components/mobile/` — komponen kecil: ikon SVG inline, bottom bar, top bar (judul + tombol kembali), field form, tombol, chip status.
- Ornamen misterius yang dipertahankan di mobile: palet gelap phosphor, garis pemisah tipis, caret berkedip (CSS, hormat `prefers-reduced-motion`), ASCII skull statis, label bergaya prompt `root@gabut:~$`. Yang dibuang: noise, scanline, flicker, vignette, animasi frame tengkorak.
- Target berat: CSS + JS mobile ≤ 30 KB sebelum gzip; ikon SVG inline; gambar rekening lazy-load.
- Aksesibilitas: setiap input berlabel, target sentuh ≥ 44px, focus ring terlihat, kontras teks memadai di atas latar gelap.

### Layar

1. **Landing** — terminal screen sempit: judul GABUT + caret, lede, CTA `masuk ke sistem` (atau `buka dashboard` bila login), tiga nilai manifesto ringkas, skull statis, footer.
2. **Login** — form email + kata sandi (tanpa passkey karena butuh JS passkeys/Livewire), checkbox "ingat perangkat ini", tautan lupa sandi (ke halaman desktop), pesan galat, status sesi. POST ke `login.store` yang sudah ada.
3. **Dashboard** — sapaan + tanggal, panel kesiapan `x/3` dengan segmen, daftar cek keamanan (email, 2FA, passkey) yang menaut ke `settings/security`, tombol cepat ke profil & tampilan. Bottom bar.
4. **Rekening** —
   - Daftar: kartu per rekening (nama, bank, chip jenis Personal/PT, nomor rekening, jumlah gambar), pencarian `?q=` (nama, nomor rekening, bank, no. grup), paginasi 10/halaman, tombol Tambah, tautan detail/edit/hapus.
   - Detail: semua field kelompok kartu; `password_email` tertutup bawaan dengan tombol "tampilkan"; galeri gambar.
   - Form tambah/edit: satu kolom, dikelompokkan — Identitas (jenis, nama nasabah, bank, cabang), Nomor (rekening, no. grup, HP `inputmode=tel`, sub-agent), Kartu ATM (nomor kartu `inputmode=numeric`, valid thru `MM/YY`, jenis kartu), Kredensial (email, password + toggle, username m-banking, ibu kandung), Gambar (multi-file + preview, hapus gambar tersimpan saat edit).
   - Hapus: konfirmasi inline/halaman, hapus file gambar dari storage.
   - Semua aksi mobile memakai aturan validasi dan alur simpan yang sama dengan desktop.
5. **Profil** — form nama + email (email berubah → `email_verified_at` direset, sama seperti desktop), pesan "tersimpan", peringatan email belum terverifikasi + tombol kirim ulang. Bottom bar.
6. **Offline** — halaman statis bergaya terminal "koneksi terputus".

### Bottom bar

- Fixed di bawah, tinggi nyaman sentuh (≥ 48px), `padding-bottom: env(safe-area-inset-bottom)`.
- Item: Home (`dashboard`), Rekening (`rekening.index`, hanya bila `@can('rekening.manage')`), Profil (`profile.edit`). Penanda aktif dari nama route. Ikon SVG inline + label.

### Logika bersama Rekening

- `App\Concerns\RekeningValidationRules` — memuat aturan 15 field + `newImages`/`images.*`; dipakai komponen Livewire desktop dan `StoreRekeningRequest`/`UpdateRekeningRequest` mobile.
- `App\Actions\RekeningImages` (atau nama setara) — `attach(Rekening, array $files)`, `remove(RekeningImage)`, `removeAll(Rekening)`; dipakai komponen desktop (`save`, `removeStoredImage`, `delete`) dan controller mobile.
- Normalisasi payload (string kosong → `null`) dilakukan di satu tempat bersama agar baris yang dihasilkan identik.
- Perilaku desktop tidak berubah; test Rekening yang sudah ada harus tetap hijau.

### PWA

- `public/manifest.webmanifest`: `name`/`short_name` "GABUT", `lang` "id", `start_url` `/dashboard`, `scope` `/`, `display` `standalone`, `background_color`/`theme_color` gelap (selaras `--term-bg`), ikon 192 & 512 (plus versi maskable) di `public/icons/`.
- Ikon PNG di-generate sekali dari grid ASCII skull (pixel-art) memakai PHP GD (GD tersedia; hanya PNG hasilnya yang di-commit), latar gelap + skull phosphor.
- `public/sw.js`: precache aset shell + `/offline`; navigasi network-only dengan fallback `/offline` saat offline; cache-first untuk `/build/assets/*` dan `/icons/*`. **Tidak pernah** menyimpan respons HTML halaman terautentikasi.
- `GET /offline` (publik, tanpa auth) → `mobile/offline.blade.php`.
- Registrasi service worker hanya di halaman mobile; pengguna desktop tidak pernah mendaftarkan SW.
- Tombol "pasang aplikasi" kecil di top bar hanya muncul saat browser memicu `beforeinstallprompt`; iOS memakai menu "Add to Home Screen" bawaan (tanpa UI tambahan).

### Pengujian

- Feature test: deteksi UA (iPhone/Android/tablet → mobile; desktop UA → desktop), cookie `?desktop=1` menang atas UA dan `?mobile=1` menghapusnya.
- `/login` mobile merender form mobile dan POST `login.store` berhasil.
- Dashboard mobile: butuh auth, menampilkan skor kesiapan, tidak memuat panel Runtime; bottom bar memuat menu sesuai izin.
- Rekening mobile: daftar + cari + paginasi; tambah dengan gambar; edit + hapus gambar tersimpan; hapus rekening menghapus file; user tanpa `rekening.manage` mendapat 403.
- Profil mobile: ubah nama/email (email berubah → verifikasi direset), kirim ulang verifikasi.
- `/offline`, `manifest.webmanifest`, dan `sw.js` tersaji; manifest valid dan punya ikon 192 & 512.
- Suite desktop yang ada tetap hijau.

### File baru / tersentuh (perkiraan)

Baru: `app/Support/MobileDetector.php`, middleware viewport, controller mobile (halaman + aksi Rekening/Profil), `app/Concerns/RekeningValidationRules.php`, action gambar Rekening, `resources/views/layouts/mobile.blade.php`, `resources/views/mobile/*`, `resources/views/components/mobile/*`, `resources/css/mobile.css`, `resources/js/mobile.js`, `public/manifest.webmanifest`, `public/sw.js`, `public/icons/*`, `routes/mobile.php` (bila dipisah).
Tersentuh: `routes/web.php` (grup middleware + route aksi), `routes/settings.php`, `bootstrap/app.php` (alias middleware), `FortifyServiceProvider` (pilih view login), `vite.config.js` (entri CSS/JS mobile), komponen `⚡rekening.blade.php` (pakai kelas bersama), test baru di `tests/Feature/Mobile/`.

## Yang tersisa untuk builder

- Detail tata letak tiap layar, pemilihan ikon SVG, dan pengelompokan field form Rekening (kerangka di atas wajib diikuti).
- Nama route/controller final dan apakah route mobile dipisah ke `routes/mobile.php`.
- Bentuk persis kelas aturan bersama (trait vs FormRequest) dan action gambar.
- Ukuran/komposisi ikon PWA final dan isi cache precache SW.
