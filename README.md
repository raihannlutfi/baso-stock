# BASO STOCK

Aplikasi web pengelolaan stok bahan dan barang gudang Baso Solo Swalayan (Laravel 12, Blade, Tailwind CSS 4).
Acuan: `docs/prd.md`, `docs/DATABASE.md`, `docs/TASKS.md`.

## Persyaratan

PHP 8.2+ (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`), Composer, Node.js 20+, MySQL (XAMPP untuk lokal). Docker dan Vercel CLI hanya untuk uji container/deploy.

## Menjalankan di lokal (XAMPP)

```bash
# 1. Nyalakan MySQL di XAMPP, lalu buat database (aman, tanpa DROP)
mysql -u root -h 127.0.0.1 -e "CREATE DATABASE IF NOT EXISTS baso_stock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Dependensi dan konfigurasi
composer install
npm install
cp .env.example .env          # lalu: php artisan key:generate ; sesuaikan DB_* bila perlu
php artisan key:generate

# 3. Skema dan data master (cabang PST, kategori Bahan/Plastik, satuan)
php artisan migrate
php artisan db:seed

# 4. Akun Owner pertama (interaktif; wajib ganti password saat login pertama)
php artisan app:create-owner

# 5. Jalankan
npm run dev            # atau: npm run build
php artisan serve
```

Pengaturan lokal bawaan: `DB_HOST=127.0.0.1`, `DB_DATABASE=baso_stock`, `DB_USERNAME=root`, password kosong. `.env` tidak di-commit.
Data contoh opsional (hanya `APP_ENV=local`, password acak dicetak ke konsol): `php artisan db:seed --class=DemoSeeder`.

**Jangan** menjalankan `migrate:fresh` pada database berisi data penting.

## Pengujian

```bash
php artisan test
```

Test memakai database terpisah `baso_stock_test` (lihat `phpunit.xml`) dan **mengosongkan** database itu, jadi buat dulu:
`CREATE DATABASE IF NOT EXISTS baso_stock_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`

## Struktur kode

| Lapisan | Lokasi |
|---|---|
| Logika stok (transaksi, pembatalan, penyesuaian, stok awal) | `app/Services/StockService.php`, `LedgerWriter`, `DailySummaryService`, `ItemActivationService` |
| Autentikasi dan akun | `AuthService`, `AccountService`, `UserPolicy`, gate di `AppServiceProvider` |
| Laporan | `DashboardService`, `ReportService`, `DailyReportService` |
| Cakupan cabang | `app/Support/BranchContext.php`, `app/Models/Concerns/BranchScope.php` |
| Aturan "hari ini (WIB)" | `app/Support/BusinessDay.php` (satu-satunya sumber) |

## Keputusan implementasi yang perlu diketahui

- **Hari ditutup**: ditegakkan di model `DailyStockSummary` (ubah baris tanggal lampau ditolak). Baris hari terlewat dibuat lazy oleh `DailySummaryService`, tanpa cron.
- **Barang dengan izin terbatas**: Admin tanpa `manage_stock` yang mengaktifkan barang di cabang tidak dapat mengisi stok awal; sistem memakai nilai bawaan (`DEFAULT_OPENING_STOCK`, 100) dan menandainya belum dikonfirmasi.
- **Grafik dashboard** menghitung jumlah transaksi per bulan (bukan jumlah barang) karena satuan berbeda tidak boleh dijumlahkan. Dibuat dengan CSS, tanpa pustaka grafik.
- **Filter PIC pada laporan mutasi** menghitung masuk/keluar dari transaksi PIC itu; stok awal, akhir, dan penyesuaian tidak ditampilkan karena ringkasan harian tidak menyimpan pelaku.
- **Mode "Semua Cabang"** (Owner/Admin lintas cabang) hanya untuk melihat; aksi menulis meminta memilih satu cabang.
- Laporan mutasi di layar dibatasi 93 hari; ekspor PDF 31 hari.
- Excel (opsional di PRD) tidak dikerjakan.

## Pemulihan akun Owner

Dijalankan dari komputer pengembang dengan `.env` yang menunjuk ke database tujuan:

```bash
php artisan app:reset-owner-password [username]
```

Password direset ke sementara, akun dibuka kuncinya/diaktifkan, semua sesi diakhiri, dan tercatat di log.

## Deploy ke Vercel (container)

> Berkas `Dockerfile.vercel`, `Caddyfile`, dan `vercel.json` belum diuji di akun Vercel nyata. Sintaks layanan container di `vercel.json` ditulis berdasarkan dokumentasi pada PRD 4.2 dan perlu dicocokkan dengan dokumentasi Vercel terbaru sebelum deploy.

1. Siapkan database produksi (TiDB Cloud Starter atau PostgreSQL) dengan akun khusus aplikasi, region berdekatan dengan fungsi.
2. Isi environment variable di Vercel (jangan commit): `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_TIMEZONE=Asia/Jakarta`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `LOG_CHANNEL=stderr`, `DEFAULT_OPENING_STOCK=100`. Untuk TiDB tambahkan opsi SSL sesuai petunjuk penyedia.
3. Migration sebagai langkah rilis terpisah, bukan saat container mulai:
   ```bash
   php artisan migrate --force && php artisan db:seed --force && php artisan app:create-owner
   ```
4. `vercel deploy` (preview) lalu `vercel deploy --prod`.
5. **Rollback**: promosikan deployment sebelumnya dari dashboard Vercel. Skema database tidak otomatis mundur; migration dibuat additive.
6. **Backup**: aktifkan backup penyedia database dan unduh salinan berkala (`mysqldump`) ke tempat lain; uji pulih sebelum operasional.

Vercel Hobby hanya untuk penggunaan personal nonkomersial; operasional usaha memerlukan Pro (PRD 4.3).
Aplikasi stateless: sesi dan cache di database, log ke stderr, PDF dibuat di memori.

## Daftar periksa kesetaraan fitur (laptop dan Android)

Satu aplikasi responsif; tidak ada fitur yang bergantung pada hover atau perangkat tertentu. Tabel menjadi kartu di bawah 768 px, target sentuh min. 44 px (`min-h-11`).

| Fitur | Laptop | Android | Diuji manual |
|---|:--:|:--:|:--:|
| Login, ganti password | ✓ | ✓ | belum |
| Catat barang masuk/keluar (multi-item) | ✓ | ✓ | belum |
| Laporan harian stok | ✓ | ✓ | belum |
| Barang, riwayat, laporan stok/mutasi | ✓ | ✓ | belum |
| Pengguna, log, cabang | ✓ | ✓ | belum |

Kolom "Diuji manual" harus diisi saat uji di Chrome Android (360 px) dan Chrome/Edge laptop.
