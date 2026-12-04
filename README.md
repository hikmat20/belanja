# BelanjaKeluarga (Laravel 13)

Aplikasi pencatat kebutuhan & pengeluaran belanja rumah tangga untuk suami-istri.
Stack: Laravel 13 · MySQL · Blade · Tailwind CSS 4 · Chart.js · PWA.

## Status
**Tahap 1:** login, master kategori & barang (CRUD), dashboard, tema terang/gelap/sistem, PWA, skema database lengkap + data awal.
**Tahap 2 (paket ini):** Belanja (centang barang, jumlah & harga, total langsung, tambah barang baru), Review & simpan transaksi, Riwayat (filter bulan/tanggal, cari, detail, edit, hapus), Laporan (harian, per kategori, barang tersering, riwayat harga, perbandingan bulan).
Semua fitur pada mockup sudah tersedia. Belum ada: ekspor PDF/Excel, manajemen pengguna, dan mode offline untuk input belanja.

## Prasyarat
- PHP **8.3+** dengan ekstensi umum Laravel (mbstring, openssl, pdo_mysql, xml, ctype, json, tokenizer, fileinfo)
- Composer 2
- MySQL 8 / MariaDB (atau SQLite, lihat bawah)
- Node.js hanya jika ingin mengubah tampilan (aset hasil build sudah disertakan di `public/build`)

## Menjalankan di lokal
```bash
composer install
php artisan key:generate

# buat database kosong dulu, mis. lewat phpMyAdmin / terminal:
#   mysql -u root -e "CREATE DATABASE belanja_keluarga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
# lalu sesuaikan DB_USERNAME / DB_PASSWORD di file .env

php artisan migrate --seed
php artisan serve
```
Buka http://localhost:8000 lalu masuk dengan **suami** atau **istri**, sandi **belanja123**.
Ganti sandi dan hapus `DemoTransactionSeeder` dari `DatabaseSeeder` sebelum dipakai sungguhan.

### Pakai SQLite (tanpa MySQL)
Di `.env`: `DB_CONNECTION=sqlite`, hapus baris `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, lalu `touch database/database.sqlite` dan jalankan `php artisan migrate --seed`.

### Mengubah tampilan (opsional)
```bash
npm install
npm run dev     # mode pengembangan (hot reload)
npm run build   # build produksi ke public/build
```

## Skema database
| Tabel | Isi |
|---|---|
| `users` | pengguna (`username`, `name`, `password`) |
| `categories` | kategori barang (`name`, `sort_order`) |
| `items` | master barang (`category_id`, `name`, `default_qty` null = belum ditentukan, `unit`, `is_active`) |
| `transactions` | satu kali belanja (`user_id` pencatat, `shopped_on`, `total`) |
| `transaction_items` | baris barang yang dibeli, disimpan sebagai snapshot (`name`, `category_name`, `qty`, `unit`, `price`, `subtotal`) agar riwayat tidak berubah saat master barang diedit |

## Struktur penting
- `routes/web.php` — semua rute
- `app/Http/Controllers/` — Auth, Dashboard, Item, Category, Shopping, History, Report
- `app/Models/` — User, Category, Item, Transaction, TransactionItem
- `database/seeders/` — pengguna, master barang (data asli), transaksi contoh
- `resources/views/` — layout, login, dashboard, daftar barang, belanja (`shop/`), riwayat (`history/`), laporan (`reports/`)
- `resources/css/app.css` — tema (palet biru dongker, glass, mode gelap) & komponen
- `public/sw.js`, `public/manifest.webmanifest` — PWA (butuh HTTPS atau localhost)

## Push ke GitHub
Repo: `git@github.com:hikmat20/belanja.git`
```bash
./scripts/push-to-github.sh "Tahap 1 & 2: login, master barang, belanja, riwayat, laporan"
```
Skrip ini menolak jika `.env` belum diabaikan git, lalu commit, menambahkan remote `origin`, dan push ke `main`. Butuh SSH key yang sudah terdaftar di GitHub (cek dengan `ssh -T git@github.com`).
Setiap push ke `main` menjalankan CI (`.github/workflows/ci.yml`): install, build aset, dan `php artisan test`.

## Tes
```bash
php artisan test
```
