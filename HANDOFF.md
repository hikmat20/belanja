# HANDOFF — BelanjaKeluarga

Dokumen serah-terima untuk melanjutkan pengembangan di chat/sesi baru (Claude chat, Claude Code, atau developer lain).
Terakhir diperbarui: 2026-12-04.

## 1. Ringkasan
Aplikasi web pencatat kebutuhan & pengeluaran belanja rumah tangga untuk **suami dan istri**, dipakai terutama lewat **smartphone**.
Prioritas: mudah dipakai, input harga/jumlah cepat di HP, total belanja selalu terlihat. Bukan aplikasi ERP/akuntansi.
Seluruh UI **berbahasa Indonesia**, mata uang **Rupiah** (`Rp 1.250.000`), tanggal format Indonesia.

- Repo: `git@github.com:hikmat20/belanja.git` (akun GitHub `hikmat20`)
- Stack: **Laravel 13** (PHP 8.3+), **MySQL**, Blade, **Tailwind CSS 4** (Vite), Chart.js, PWA
- Pemilik proyek: pengembang Laravel berbahasa Indonesia; berikan jawaban dalam bahasa Indonesia.

## 2. Status
| Tahap | Isi | Status |
|---|---|---|
| Mockup | HTML tunggal (`docs/mockup/belanja-keluarga-mockup.html`), localStorage | Selesai, jadi acuan desain |
| 1 | Login, master kategori & barang (CRUD), dashboard, tema terang/gelap/sistem, PWA, skema DB + seed | Selesai |
| 2 | Belanja, Review & simpan, Riwayat (filter/detail/edit/hapus), Laporan | Selesai |
| 3a | Pengaturan: ganti sandi, kelola pengguna (tambah/edit/atur ulang sandi/hapus), sandi demo dihapus dari halaman login | Selesai, teruji |
| 3b-1 | Ekspor laporan: CSV untuk Excel + halaman cetak/Simpan PDF | Selesai, teruji |
| 3b-2 (usulan) | Mode offline input belanja, APK | Belum |

**Status verifikasi (2026-12-04):** Laravel Boost sudah terpasang (`boost.json`, `.mcp.json`, dan `AGENTS.md` hasil generate). `php artisan test` lulus **22 tes / 80 assertion** (SQLite in-memory), migrasi MySQL berstatus `Ran`, dan view baru sudah dikompilasi lewat tes. `vendor/bin/pint --dirty` lulus. Uji klik manual di HP & desktop (termasuk unduh CSV dan cetak PDF) masih perlu dilakukan sebelum dipakai sungguhan.

## 3. Menjalankan
```bash
composer install
cp .env.example .env && php artisan key:generate   # .env sudah berisi pengaturan MySQL: DB belanja_keluarga
php artisan migrate --seed
npm install && npm run build                        # public/build tidak ikut repo
php artisan serve
```
Login demo: `suami` / `istri`, sandi `belanja123` (ganti sebelum dipakai sungguhan; hapus `DemoTransactionSeeder` dari `DatabaseSeeder`).

## 4. Keputusan desain (jangan diubah tanpa diminta)
- Mobile-first; **bottom navigation** di HP (Dashboard, Belanja, Daftar Barang, Riwayat, Laporan), **sidebar** di layar ≥1024px.
- Palet **biru dongker (navy)** + aksen emas/coral; gaya **fintech modern** dengan **glassmorphism** (kartu kaca, blur, bola cahaya melayang di latar).
- Tema **terang / gelap / sistem** (switcher di sidebar dan baris atas mobile; pilihan di `localStorage` kunci `bk_theme`).
- Animasi halus: kartu muncul bertahap (`.au`), angka menghitung naik (`data-n`), bar progres (`data-w`), modal bottom-sheet; dimatikan jika `prefers-reduced-motion`.
- Skala font root **95%** (`html{font-size:95%}`); input tetap 16px di mobile agar iOS tidak zoom.
- Tidak boleh ada scroll horizontal di mobile (`min-width:0` pada grid, `overflow-x:hidden`).
- Sapaan dashboard: "Halo, Selamat Belanja!".

## 5. Data master (jangan diganti dengan data dummy)
3 kategori, 32 barang asli (lihat `database/seeders/MasterDataSeeder.php`): **Sabun Persabunan**, **Dapur**, **Jajanan Anak**.
Jumlah default `-` pada sumber = **belum ditentukan** → disimpan `NULL` di `items.default_qty`. Jumlah default berbeda dari jumlah aktual pembelian. Barang tidak dibeli tidak dihapus; barang hanya bisa **dinonaktifkan**.

## 6. Arsitektur singkat
- **Rute** (`routes/web.php`): `/login`; `/` dashboard; `/barang` (+store/update/toggle); `/kategori` (store/update/destroy); `/belanja` (+store, `/belanja/barang` tambah cepat via AJAX); `/riwayat` (+edit/update/destroy); `/laporan` (+`/laporan/ekspor` CSV, `/laporan/cetak` halaman cetak); `/pengaturan` (+profil, sandi, pengguna store/update/reset-hapus).
- **Skema**: `users(username,name,password)`, `categories`, `items(category_id, default_qty NULL, unit, is_active)`, `transactions(user_id, shopped_on, total)`, `transaction_items` — **snapshot** (`name, category_name, qty, unit, price, subtotal`) agar riwayat tidak berubah saat master diedit.
- **Controller**: Auth, Dashboard, Item, Category, Shopping (create/edit/store/update/quickItem), History, Report (index/exportCsv/printReport), Settings (index/updateProfile/updatePassword/storeUser/updateUser/resetPassword/destroyUser).
- **Helper**: `App\Support\Fmt` (`rp`, `qty`, `num`, `date`), direktif Blade `@rp(...)` dan `@qty(...)`, paginasi kustom `vendor/pagination/glass.blade.php`.
- **Lokalisasi**: `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, pesan validasi di `lang/id/validation.php`.
- **Halaman Belanja** (`resources/views/shop/form.blade.php` + `_row.blade.php`): dua tampilan dalam satu `<form>` (pilih barang ↔ review). Input baris dinonaktifkan bila tidak dicentang sehingga tidak ikut terkirim. Tanggal & pencatat ada di panel review (tetap terkirim walau tersembunyi). Harga awal = harga terakhir barang itu.
- **Catatan tema (`resources/css/app.css`)**: skala warna Tailwind bernama **`emerald-*` sebenarnya NAVY** (di-override via `@theme`), dan `slate-*` di-override menjadi abu kebiruan yang **berbalik otomatis di mode gelap** lewat variabel CSS `--e*` / `--s*`. Jadi `text-emerald-700` = biru tua (terang) / biru muda (gelap). Komponen siap pakai: `.card .btn .btn-p .btn-o .btn-d .inp .ico .ibtn .rowx .mut .cat-h .modal-p .nav-l .bn-l`. Mode gelap memakai kelas `.dark` pada `<html>`.
- **Modal**: pola `.m` + `.pn`, dibuka `openM('#id')` / `closeM('#id')` (didefinisikan di `resources/js/app.js`, begitu juga `toast()`, `setTheme()`, `rp()`, `countTo()`).
- **Ekspor laporan**: `GET /laporan/ekspor?bulan=YYYY-MM` mengalirkan CSV (dipisah `;`, desimal koma, BOM UTF-8 agar rapi di Excel berbahasa Indonesia); `GET /laporan/cetak?bulan=YYYY-MM` menampilkan `resources/views/reports/print.blade.php` (A4, mandiri tanpa layout app, tombol **Cetak / Simpan PDF** memakai dialog cetak browser). Tombol **Excel** & **PDF** ada di kanan atas halaman Laporan dan mengikuti bulan terpilih. Jika suatu saat perlu `.xlsx`/`.pdf` asli dari server, tambahkan paket (`maatwebsite/excel`, `barryvdh/laravel-dompdf`) lewat persetujuan pemilik.
- **PWA**: `public/manifest.webmanifest`, `public/sw.js` (halaman network-first, aset `/build` & `/icons` cache-first), `public/offline.html`, ikon di `public/icons`. Butuh HTTPS atau localhost.

## 7. Batasan & hal yang perlu diwaspadai
- Autentikasi masih sederhana (tanpa email/reset via email). Akun seed `suami`/`istri` dengan sandi `belanja123` masih dibuat oleh `UserSeeder`; halaman login tidak lagi menampilkan sandi demo, dan sandi wajib diganti lewat menu **Pengaturan** setelah login pertama. Tidak ada pembatasan peran: semua pengguna yang login boleh mengelola pengguna lain, tetapi tidak bisa menghapus akun sendiri atau akun yang sudah punya riwayat transaksi.
- Mengedit transaksi menimpa seluruh baris dan memakai master barang saat ini; baris tanpa `item_id` tidak ikut terbawa (kasus langka).
- Laporan memuat data dengan Eloquent langsung (cukup untuk skala keluarga); belum ada cache/indeks tambahan selain `transactions.shopped_on`.
- Mockup memakai Bootstrap Icons via paket npm; tidak ada font/ikon dari CDN pada versi Laravel.

## 8. Usulan langkah berikutnya
1. Jalankan & perbaiki: `composer install`, `migrate --seed`, `php artisan test`, uji alur di browser (HP & desktop).
2. Mode offline untuk input belanja (antrean IndexedDB, sinkron ke MySQL saat online).
3. APK: bungkus PWA lewat PWABuilder/Bubblewrap (TWA) setelah situs punya HTTPS; Capacitor bila butuh fitur native (scan barcode, foto struk, notifikasi). Jika memakai Capacitor, siapkan API token (Sanctum).

## 9. Alur kerja yang diminta pemilik
- **Setiap ada perubahan, langsung commit & push ke GitHub** (`hikmat20/belanja`). Jika koneksi GitHub belum siap, **cek koneksinya dulu** sebelum bekerja.
- Status koneksi saat dokumen ini dibuat: konektor GitHub MCP di chat biasa hanya bisa **membaca** (penulisan ditolak 403 "Resource not accessible by integration" karena aplikasinya belum terpasang dengan izin tulis). **Claude GitHub App** sudah terpasang di `hikmat20` dengan akses ke `belanja` untuk **Claude Code cloud sessions** — gunakan jalur itu untuk push, atau `bash scripts/push-to-github.sh "pesan"` dari laptop.
- Gunakan bahasa Indonesia; jelaskan apa yang sudah dan belum diuji.

## 10. Prompt pembuka untuk chat/sesi baru
> Proyek ada di `hikmat20/belanja` (Laravel 13, aplikasi pencatat belanja keluarga). Baca `HANDOFF.md` dulu, lalu jalankan dan verifikasi aplikasinya (composer install, migrate --seed, php artisan test). Setelah itu lanjutkan ke langkah berikutnya di bagian 8. Setiap perubahan langsung commit dan push ke GitHub.
