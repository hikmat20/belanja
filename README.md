# BelanjaKeluarga (Laravel 13)

Aplikasi pencatat kebutuhan & pengeluaran belanja rumah tangga untuk suami-istri.
Stack: Laravel 13 · MySQL · Blade · Tailwind CSS 4 · Chart.js · PWA.

## Status
- **Tahap 1:** login, master kategori & barang (CRUD), dashboard, tema terang/gelap/sistem, PWA, skema database + data awal.
- **Tahap 2:** Belanja (centang barang, jumlah & harga, total langsung, tambah barang baru), review & simpan, Riwayat (filter bulan/tanggal, cari, detail, edit, hapus), Laporan (harian, kategori, barang tersering, riwayat harga, perbandingan bulan).
- **Tahap 3:** ekspor CSV (siap dibuka di Excel) & cetak/PDF laporan, kelola pengguna, mode offline untuk transaksi baru (antrean IndexedDB + sinkron otomatis, aman dari duplikat), dan pemulihan kata sandi lewat pertanyaan rahasia.

Semua fitur pada mockup sudah tersedia. Belum ada: APK/TWA dan backup otomatis.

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
Ganti sandi setelah login pertama. Transaksi contoh (`DemoTransactionSeeder`) hanya dibuat saat `APP_ENV=local`.

### Pakai SQLite (tanpa MySQL)
Di `.env`: `DB_CONNECTION=sqlite`, hapus baris `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, lalu `touch database/database.sqlite` dan jalankan `php artisan migrate --seed`.

### Mengubah tampilan (opsional)
```bash
npm install
npm run dev     # mode pengembangan (hot reload)
npm run build   # build produksi ke public/build
```

## Lupa kata sandi
Tidak memakai email. Setiap pengguna mengatur **pertanyaan rahasia** di menu **Pengaturan** (kartu *Pertanyaan rahasia*).

1. Di halaman masuk, tekan **Lupa kata sandi?**
2. Masukkan nama pengguna → aplikasi menampilkan pertanyaannya.
3. Jawab pertanyaan + ketik kata sandi baru (minimal 8 karakter, diulang).

Selama pertanyaan rahasia belum diatur, dashboard menampilkan pengingat dan daftar pengguna di Pengaturan menandai akun tersebut. Jawaban disimpan sebagai hash dan tidak membedakan huruf besar/kecil. Percobaan dibatasi 10 per menit. Pengguna yang belum mengatur pertanyaan rahasia harus meminta bantuan pengguna lain lewat menu **Pengaturan → Kelola pengguna** (reset sandi).

## Mode offline & PWA
- Transaksi baru saat jaringan mati masuk antrean IndexedDB (`bk-offline`) lalu dikirim ke `POST /belanja/offline` saat kembali online, saat halaman dimuat, atau lewat tombol **Sinkronkan**.
- `client_uuid` unik mencegah transaksi ganda saat kirim ulang.
- Lencana **Offline** muncul di header selama perangkat tidak terhubung, dan toast memberi tahu saat koneksi terputus/pulih.
- Antrean menunjukkan jumlah *menunggu* dan *gagal*; entri gagal (mis. barang sudah dihapus) bisa dibuang lewat tombol **Buang**.
- Hanya transaksi baru yang bisa offline; mengubah transaksi lama tetap butuh koneksi.
- Antrean terikat per perangkat & per origin. Saat logout, salinan halaman dan antrean di perangkat dibersihkan.
- Service worker (`public/sw.js`) butuh HTTPS atau `localhost`.

## Navigasi di HP
Navigasi bawah berisi **Dashboard · Belanja · Barang · Laporan · Pengaturan**.
- **Riwayat** dibuka lewat tombol shortcut di halaman **Laporan**.
- **Pengaturan** (paling kanan) membuka panel berisi profil, tautan *Profil & pengaturan*, pilihan tema (Terang/Gelap/Sistem), dan tombol **Keluar**.

## Uji di HP lewat HTTPS
```bash
php artisan serve --host=0.0.0.0 --port=8000
ngrok http 8000          # atau: cloudflared tunnel --url http://localhost:8000
```
Buka URL `https://…` di HP, lalu **Tambahkan ke layar utama** untuk mencoba mode offline. `bootstrap/app.php` sudah memercayai proxy sehingga aset tetap dimuat lewat HTTPS.

## APK Android (TWA lewat Bubblewrap)
Aplikasi dibungkus sebagai **Trusted Web Activity**: isinya PWA yang sudah ada, jadi tidak ada kode kedua yang perlu dirawat.

**Syarat**
1. Situs sudah tayang di domain **HTTPS tetap** (mis. `https://belanja.contoh.id`). URL ini ditanam ke APK dan ikonnya diunduh dari sana saat proyek Android disiapkan, jadi jangan memakai ngrok gratis yang berubah setiap restart.
2. Keystore tetap (`android.keystore`) beserta kata sandinya. Keystore harus sama untuk setiap versi; kalau berubah, aplikasi lama tidak bisa diperbarui dan pengguna harus memasang ulang.

### Lewat GitHub Actions (disarankan, tanpa memasang apa pun)
Workflow `.github/workflows/apk.yml` membangun APK + AAB di runner Ubuntu (JDK 17 dan Android SDK sudah tersedia).

Sekali saja, buat keystore di komputer (butuh JDK 17: `winget install Microsoft.OpenJDK.17`) lalu ubah ke base64:
```bash
keytool -genkeypair -v -keystore android.keystore -alias android \
  -keyalg RSA -keysize 2048 -validity 10000 \
  -storepass 'SANDI_ANDA' -keypass 'SANDI_ANDA' \
  -dname "CN=BelanjaKeluarga, O=BelanjaKeluarga, C=ID"
base64 -w0 android.keystore     # Windows: certutil -encode android.keystore keystore.b64
```
Tambahkan di GitHub **Settings → Secrets and variables → Actions**:

| Secret | Isi |
| --- | --- |
| `TWA_KEYSTORE_BASE64` | keluaran base64 dari `android.keystore` |
| `TWA_KEYSTORE_PASSWORD` | kata sandi keystore |
| `TWA_KEY_PASSWORD` | kata sandi key, harus sama persis dengan `-keypass` saat `keytool` (contoh di atas: `SANDI_ANDA`). Bukan `android`. |

Lalu **Actions → APK (TWA) → Run workflow**, isi domain, applicationId (mis. `id.belanjakeluarga`, harus sama dengan `TWA_PACKAGE_NAME` di server), dan versi. Hasilnya artifact `apk-twa-N` berisi `app-release-signed.apk`, `app-release-bundle.aab`, dan `assetlinks.json`; sidik jarinya juga tampil di ringkasan job.

### Build manual (komputer atau server Linux)
```bash
npm i -g @bubblewrap/cli
cd twa
npm install
TWA_HOST=belanja.contoh.id TWA_PACKAGE_ID=id.belanjakeluarga TWA_VERSION_CODE=1 node prepare.cjs
BUBBLEWRAP_KEYSTORE_PASSWORD='SANDI' BUBBLEWRAP_KEY_PASSWORD='SANDI' bubblewrap build --skipPwaValidation
bubblewrap install      # bila HP tersambung lewat adb
```
`twa/prepare.cjs` mengisi `twa/twa-manifest.template.json` (warna, nama, ikon) lalu membuat proyek Android tanpa pertanyaan interaktif. Proyek hasil generate, `android.keystore`, dan APK/AAB diabaikan git.

## Deploy (ringkas)
```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache route:cache view:cache
```
Setel `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`. Pastikan server meneruskan `X-Forwarded-Proto` dan HTTPS aktif agar PWA berjalan.

Ikon PWA sengaja disimpan di `/img/icons/`, bukan `/icons/`: Apache Debian/Ubuntu punya `Alias /icons/` bawaan yang menutupi folder aplikasi sehingga ikon menjadi 404 (manifest dan APK TWA ikut gagal).

## Skema database
| Tabel | Isi |
|---|---|
| `users` | pengguna (`username`, `name`, `password`, `security_question`, `security_answer` ter-hash) |
| `categories` | kategori barang (`name`, `sort_order`) |
| `items` | master barang (`category_id`, `name`, `default_qty` null = belum ditentukan, `unit`, `is_active`) |
| `transactions` | satu kali belanja (`user_id` pencatat, `shopped_on`, `total`, `client_uuid`) |
| `transaction_items` | baris barang yang dibeli, disimpan sebagai snapshot (`name`, `category_name`, `qty`, `unit`, `price`, `subtotal`) agar riwayat tidak berubah saat master barang diedit |

## Struktur penting
- `routes/web.php` — semua rute
- `app/Http/Controllers/` — Auth, ForgotPassword, Dashboard, Item, Category, Shopping, History, Report, Settings
- `app/Models/` — User, Category, Item, Transaction, TransactionItem
- `database/seeders/` — pengguna, master barang (data asli), transaksi contoh (khusus lokal)
- `resources/views/` — layout, login & lupa sandi (`auth/`), dashboard, daftar barang, belanja (`shop/`), riwayat (`history/`), laporan (`reports/`), pengaturan
- `resources/js/offline.js` — antrean offline; `resources/css/app.css` — tema & komponen
- `public/sw.js`, `public/manifest.webmanifest` — PWA (butuh HTTPS atau localhost)

## Push ke GitHub
Repo: `git@github.com:hikmat20/belanja.git`
```bash
./scripts/push-to-github.sh "pesan commit"
```
Skrip ini menolak jika `.env` belum diabaikan git, lalu commit, menambahkan remote `origin`, dan push ke `main`. Butuh SSH key yang sudah terdaftar di GitHub (cek dengan `ssh -T git@github.com`).
Setiap push ke `main` menjalankan CI (`.github/workflows/ci.yml`): install, build aset, dan `php artisan test`.

## Tes
```bash
php artisan test
```
