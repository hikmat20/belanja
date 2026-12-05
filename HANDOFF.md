# HANDOFF — BelanjaKeluarga

Dokumen serah-terima untuk melanjutkan pengembangan di chat/sesi baru (Claude chat, Claude Code, atau developer lain).
Terakhir diperbarui: 2026-12-05.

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
| 3b-2 | Input belanja offline: antrean IndexedDB, sinkron otomatis saat online, anti-duplikat | Selesai, teruji |
| 3b-3 | Lupa sandi lewat pertanyaan rahasia (tanpa email) + pertanyaan rahasia di Pengaturan | Selesai, teruji |
| 3b-4 | APK/TWA (Bubblewrap) | Siap: `.github/workflows/apk.yml` + `twa/prepare.cjs` membangun APK/AAB lewat GitHub Actions (atau manual); endpoint `/.well-known/assetlinks.json`; butuh domain HTTPS tetap + secret keystore |

**Status verifikasi (2026-12-05):** `php artisan test` lulus **45 tes / 176 assertion** (SQLite in-memory); migrasi `add_security_question_to_users_table` sudah dijalankan di MySQL lokal. `vendor/bin/pint --dirty` lulus. Uji klik manual di HP & desktop (termasuk unduh CSV, cetak PDF, belanja offline, dan alur lupa sandi) masih perlu dilakukan sebelum dipakai sungguhan.

## 3. Menjalankan
```bash
composer install
cp .env.example .env && php artisan key:generate   # .env sudah berisi pengaturan MySQL: DB belanja_keluarga
php artisan migrate --seed
npm install && npm run build                        # public/build tidak ikut repo
php artisan serve
```
Login demo: `suami` / `istri`, sandi `belanja123` (ganti sebelum dipakai sungguhan). `DemoTransactionSeeder` hanya berjalan saat `APP_ENV=local`, jadi transaksi contoh tidak ikut masuk ke database produksi.

**Uji di HP lewat tunnel (ngrok/Cloudflare/Tailscale serve):**
```bash
php artisan serve --host=0.0.0.0 --port=8000
ngrok http 8000                     # atau: cloudflared tunnel --url http://localhost:8000
```
`bootstrap/app.php` memakai `trustProxies(at: '*')` supaya header `X-Forwarded-Proto` dari tunnel dibaca dan aset dimuat lewat HTTPS (tanpa ini CSS/JS jadi "mixed content" dan tidak tampil). Uji Wi-Fi lokal (`http://192.168.x.x:8000`) tetap tidak mengaktifkan service worker karena bukan secure context; untuk uji offline penuh gunakan URL HTTPS.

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
- **Rute** (`routes/web.php`): `/login`; `/lupa-sandi` (+ `/lupa-sandi/verifikasi`, keduanya `throttle:10,1`); `/` dashboard; `/barang` (+store/update/toggle); `/kategori` (store/update/destroy); `/belanja` (+store, `/belanja/offline` sinkron antrean offline dengan `throttle:30,1`, `/belanja/barang` tambah cepat via AJAX); `/riwayat` (+edit/update/destroy); `/laporan` (+`/laporan/ekspor` CSV, `/laporan/cetak` halaman cetak); `/pengaturan` (+profil, keamanan/pertanyaan rahasia, sandi, pengguna store/update/reset-hapus).
- **Skema**: `users(username,name,password,security_question NULL,security_answer hash NULL)`, `categories`, `items(category_id, default_qty NULL, unit, is_active)`, `transactions(user_id, shopped_on, total, client_uuid UNIQUE NULL)`, `transaction_items` — **snapshot** (`name, category_name, qty, unit, price, subtotal`) agar riwayat tidak berubah saat master diedit.
- **Controller**: Auth, ForgotPassword, Dashboard, Item, Category, Shopping (create/edit/store/update/quickItem), History, Report (index/exportCsv/printReport), Settings (index/updateProfile/updatePassword/storeUser/updateUser/resetPassword/destroyUser).
- **Helper**: `App\Support\Fmt` (`rp`, `qty`, `num`, `date`), direktif Blade `@rp(...)` dan `@qty(...)`, paginasi kustom `vendor/pagination/glass.blade.php`.
- **Lokalisasi**: `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, pesan validasi di `lang/id/validation.php`.
- **Halaman Belanja** (`resources/views/shop/form.blade.php` + `_row.blade.php`): dua tampilan dalam satu `<form>` (pilih barang ↔ review). Input baris dinonaktifkan bila tidak dicentang sehingga tidak ikut terkirim. Tanggal & pencatat ada di panel review (tetap terkirim walau tersembunyi). Harga awal = harga terakhir barang itu.
- **Catatan tema (`resources/css/app.css`)**: skala warna Tailwind bernama **`emerald-*` sebenarnya NAVY** (di-override via `@theme`), dan `slate-*` di-override menjadi abu kebiruan yang **berbalik otomatis di mode gelap** lewat variabel CSS `--e*` / `--s*`. Jadi `text-emerald-700` = biru tua (terang) / biru muda (gelap). Komponen siap pakai: `.card .btn .btn-p .btn-o .btn-d .inp .ico .ibtn .rowx .mut .cat-h .modal-p .nav-l .bn-l`. Mode gelap memakai kelas `.dark` pada `<html>`.
- **Modal**: pola `.m` + `.pn`, dibuka `openM('#id')` / `closeM('#id')` (didefinisikan di `resources/js/app.js`, begitu juga `toast()`, `setTheme()`, `rp()`, `countTo()`).
- **Ekspor laporan**: `GET /laporan/ekspor?bulan=YYYY-MM` mengalirkan CSV (dipisah `;`, desimal koma, BOM UTF-8 agar rapi di Excel berbahasa Indonesia); `GET /laporan/cetak?bulan=YYYY-MM` menampilkan `resources/views/reports/print.blade.php` (A4, mandiri tanpa layout app, tombol **Cetak / Simpan PDF** memakai dialog cetak browser). Tombol **Excel** & **PDF** ada di kanan atas halaman Laporan dan mengikuti bulan terpilih. Jika suatu saat perlu `.xlsx`/`.pdf` asli dari server, tambahkan paket (`maatwebsite/excel`, `barryvdh/laravel-dompdf`) lewat persetujuan pemilik.
- **Mode offline**: `resources/js/offline.js` menyimpan belanja ke IndexedDB (`bk-offline` → store `antrean`, keyPath `uuid`) saat `navigator.onLine` mati atau `fetch` gagal, lalu mengirim semua entri ke `POST /belanja/offline` setiap kali halaman dimuat / kembali online / tombol **Sinkronkan** ditekan. Server menolak duplikat lewat `transactions.client_uuid` (uuid dari perangkat), sehingga kirim ulang aman. Bar kuning "N belanja menunggu sinkron" ada di atas konten pada `layouts/app.blade.php`. Rute sinkron dibatasi `throttle:30,1`. Hanya untuk **transaksi baru**; mengubah transaksi tetap butuh koneksi. Saat **logout**, salinan halaman (`caches`) dan antrean IndexedDB `bk-offline` dihapus dari perangkat lewat skrip di `resources/views/auth/login.blade.php`.
- **Navigasi HP**: navigasi bawah = Dashboard, Belanja, Barang, Laporan, Pengaturan (tombol panel `#mn`: profil, tautan Pengaturan, tema, keluar — array `$mnav` di `layouts/app.blade.php`). Riwayat lewat tombol shortcut di halaman Laporan. Baris ikon kanan-atas (Pengaturan/tema/keluar) sudah dihapus dari mobile; yang tersisa hanya lencana Offline.
- **Indikator jaringan**: `initNetworkBadge()` di `resources/js/offline.js` menampilkan lencana `[data-net]` ("Offline") di header mobile & sidebar saat `navigator.onLine` mati, plus toast saat koneksi terputus/pulih.
- **PWA**: `public/manifest.webmanifest`, `public/sw.js` (`bk-v2`: navigasi network-first + salinan halaman disimpan agar form belanja bisa dibuka offline, aset `/build` & `/icons` cache-first), `public/offline.html`, ikon di `public/icons`. Butuh HTTPS atau localhost.

## 7. Batasan & hal yang perlu diwaspadai
- Autentikasi masih sederhana: tanpa email. Pemulihan sandi memakai **pertanyaan rahasia** yang diatur sendiri di **Pengaturan** (jawaban di-hash, tidak membedakan huruf besar/kecil, `throttle:10,1`). Pengguna yang belum mengatur pertanyaan rahasia melihat pengingat di dashboard, ditandai "belum ada pertanyaan rahasia" pada daftar Kelola pengguna, dan harus direset oleh pengguna lain. Akun seed `suami`/`istri` dengan sandi `belanja123` masih dibuat oleh `UserSeeder`; halaman login tidak lagi menampilkan sandi demo, dan sandi wajib diganti lewat menu **Pengaturan** setelah login pertama. Tidak ada pembatasan peran: semua pengguna yang login boleh mengelola pengguna lain, tetapi tidak bisa menghapus akun sendiri atau akun yang sudah punya riwayat transaksi.
- Mengedit transaksi menimpa seluruh baris dan memakai master barang saat ini; baris tanpa `item_id` tidak ikut terbawa (kasus langka).
- Antrean offline tersimpan per perangkat/peramban dan hanya berisi transaksi baru. Bila sesi login kedaluwarsa, sinkron tertahan (HTTP 419) sampai halaman dimuat ulang lalu login; bila barang sudah dihapus, entri ditolak dan tetap di antrean. Daftar barang di halaman offline adalah salinan terakhir saat halaman dibuka, jadi bisa tertinggal dari master.
- Bar antrean menampilkan jumlah yang **menunggu** dan yang **gagal** (mis. barang sudah dihapus atau sesi kedaluwarsa); entri gagal tidak dikirim ulang otomatis dan bisa dibuang lewat tombol **Buang** (dengan konfirmasi). Antrean terikat pada satu origin browser, jadi antrean di `localhost` tidak ikut ke URL ngrok.
- Laporan memuat data dengan Eloquent langsung (cukup untuk skala keluarga); belum ada cache/indeks tambahan selain `transactions.shopped_on`.
- Mockup memakai Bootstrap Icons via paket npm; tidak ada font/ikon dari CDN pada versi Laravel.

## 8. Usulan langkah berikutnya
1. Uji regresi manual di HP & desktop: login/logout, **lupa sandi** (pertanyaan rahasia), CRUD barang & kategori, belanja offline + Sinkronkan + Buang, unduh CSV (buka di Excel), cetak/Simpan PDF, pengaturan pengguna, mode gelap, lebar 360px.
2. Tambah tes untuk area yang belum tercakup: statistik dashboard, filter Riwayat, agregat Laporan (total/kategori/perbandingan bulan).
3. Backup database otomatis (mis. command `belanja:backup` memakai `mysqldump` + jadwal Task Scheduler, simpan 14 hari terakhir).
4. APK: jalankan workflow **APK (TWA)** setelah situs tayang di domain HTTPS tetap (secret `TWA_KEYSTORE_BASE64`, `TWA_KEYSTORE_PASSWORD`, `TWA_KEY_PASSWORD`), lalu isi `TWA_PACKAGE_NAME` + `TWA_SHA256` agar tanpa address bar; Capacitor bila butuh fitur native (scan barcode, foto struk, notifikasi). Jika memakai Capacitor, siapkan API token (Sanctum).

## 9. Alur kerja yang diminta pemilik
- **Setiap ada perubahan, langsung commit & push ke GitHub** (`hikmat20/belanja`). Jika koneksi GitHub belum siap, **cek koneksinya dulu** sebelum bekerja.
- Status koneksi saat dokumen ini dibuat: konektor GitHub MCP di chat biasa hanya bisa **membaca** (penulisan ditolak 403 "Resource not accessible by integration" karena aplikasinya belum terpasang dengan izin tulis). **Claude GitHub App** sudah terpasang di `hikmat20` dengan akses ke `belanja` untuk **Claude Code cloud sessions** — gunakan jalur itu untuk push, atau `bash scripts/push-to-github.sh "pesan"` dari laptop.
- Gunakan bahasa Indonesia; jelaskan apa yang sudah dan belum diuji.

## 10. Prompt pembuka untuk chat/sesi baru
> Proyek ada di `hikmat20/belanja` (Laravel 13, aplikasi pencatat belanja keluarga). Baca `HANDOFF.md` dulu, lalu jalankan dan verifikasi aplikasinya (composer install, migrate --seed, php artisan test). Setelah itu lanjutkan ke langkah berikutnya di bagian 8. Setiap perubahan langsung commit dan push ke GitHub.
