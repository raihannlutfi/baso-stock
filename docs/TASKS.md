# TASKS — BASO STOCK

**Dokumen acuan:** `prd.md` v4.0 dan `DATABASE.md` v4.0
**Versi:** 4.0 (revisi dari 3.0)
**Teknologi:** Laravel 12, PHP 8.2+, Blade, Tailwind CSS; database MySQL-kompatibel (TiDB Cloud Starter) atau PostgreSQL; penerapan di Vercel (container Docker + FrankenPHP); XAMPP hanya untuk pengembangan lokal
**Database lokal:** `baso_stock`

> Cara memakai: kerjakan fase berurutan dan tandai `[x]` hanya setelah implementasi **dan** pengujiannya selesai. **Laporan KP adalah referensi utama**; bila ada perbedaan antara laporan, PRD, DATABASE, dan TASKS, ikuti urutan prioritas di PRD 0.1 dan catat perbedaannya. Jangan mengubah requirement tanpa kesepakatan dengan Owner dan dosen pembimbing. Jika memakai AI coding assistant, minta ia membaca PRD dan DATABASE lebih dulu dan tetap tinjau hasilnya.

**Label:** `[FR-xx]` kebutuhan fungsional (wajib). `[NFR-xx]` kebutuhan nonfungsional. Prioritas: **W** wajib, **D** disarankan (turun ke pengembangan lanjutan bila waktu KP tidak cukup), **O** opsional.

## Pemetaan fase ke tahapan laporan (Bab 3.2)

| Tahapan di laporan | Fase |
|---|---|
| Analisis Kebutuhan | 1 |
| Perancangan Sistem | 2 |
| Implementasi Sistem | 3 – 14 |
| Pengujian Sistem | 15 |
| Penerapan dan serah terima | 16 |

## Ringkasan perubahan dari versi 3.0

- Mode B final: **penerapan di Vercel (container)**, aplikasi **stateless**; tugas PC server dan jaringan toko dihapus.
- **Stok awal harian** (bawaan 100, otomatis, manual) dan **ringkasan harian** (tabel `daily_stock_summaries`); **hari yang ditutup tidak dapat diubah**.
- **Laporan Harian Stok** menggantikan Laporan Penanggung Jawab; masuk **NFR-01**.
- Fase **aset ringan** dan **kesetaraan laptop/Android**.
- Setiap tugas diberi label FR/NFR dan prioritas.

---

## 0. Persiapan Database Lokal (XAMPP) — WAJIB PERTAMA

- [x] **0.1 Jalankan XAMPP** (Apache dan MySQL aktif; `http://localhost/phpmyadmin` terbuka).
- [x] **0.2 Buat database `baso_stock`**

  ```sql
  CREATE DATABASE IF NOT EXISTS baso_stock
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
  ```

  Jangan memakai `DROP DATABASE`.
- [x] **0.3 Isi `.env` lokal** (`DB_DATABASE=baso_stock`, kredensial XAMPP). Jangan commit `.env`.
- [x] **0.4 Periksa koneksi** dengan `php artisan migrate:status`. Jangan jalankan `migrate:fresh` pada data penting.

---

## 1. Analisis Kebutuhan dan Persiapan Proyek

- [ ] **1.1 Putuskan butir terbuka** bersama Owner dan dosen pembimbing (PRD bagian 18) dan catat sebagai bahan Bab 3.2.1:
  - Paket Vercel: Hobby (demo/KP) atau Pro (operasional usaha).
  - Database produksi: TiDB Cloud Starter atau PostgreSQL.
  - Persetujuan Owner atas nilai bawaan stok awal 100 dan atas aturan set stok awal hari (PRD 9.4).
  - Aturan transaksi terlambat lewat tengah malam (PRD 18 butir 5).
  - Klasifikasi NFR (riwayat, log, Laporan Harian Stok, UI multi-cabang) disetujui dosen pembimbing.
- [ ] **1.2 Sinkronkan dengan laporan** sesuai PRD Lampiran A (ruang lingkup, PIECES, tujuan, judul, hak akses).
- [x] **1.3 Periksa lingkungan**: PHP 8.2+, Composer, Node.js/npm, Docker (untuk uji container lokal), Vercel CLI; ekstensi PHP `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`.
- [x] **1.4 Buat proyek Laravel 12** dan pastikan versi benar.
- [x] **1.5 Frontend**: Blade dan Tailwind dengan Vite; `npm run build` tanpa error; **tanpa pustaka CDN berat dan tanpa web font**.
- [x] **1.6 Zona waktu dan bahasa**: `APP_TIMEZONE=Asia/Jakarta`, locale Indonesia. Buat helper tunggal "hari ini (WIB)" yang dipakai seluruh aturan hari berjalan.
- [x] **1.7 Git dan README awal**: `.gitignore` benar; `.env` dan berkas rahasia tidak masuk repository.

---

## 2. Perancangan Sistem

- [ ] **2.1 Use case** untuk Owner, Admin (dengan izin opsional), dan PIC.
- [ ] **2.2 Alur proses**: inisiasi stok awal (manual/bawaan), pergantian hari (stok awal otomatis), barang masuk/keluar, pembatalan, penyesuaian, set stok awal hari, pembuatan akun, kunci/buka kunci/paksa logout, Laporan Harian Stok.
- [ ] **2.3 Basis data**: ERD dan kamus data dari `DATABASE.md` (14 tabel).
- [ ] **2.4 Antarmuka**: wireframe **mobile-first** untuk login, dashboard, form transaksi, Laporan Harian Stok, manajemen pengguna; turunkan tampilan laptop dari tampilan HP, bukan sebaliknya.
- [ ] **2.5 Arsitektur penerapan Vercel** (diagram: pengguna → Vercel container → database; sesi di database).
- [ ] **2.6 Dokumentasikan** sebagai bahan Bab 4.1 laporan.

---

## 3. Migration dan Seeder

- [x] **3.1 `branches`, `users`** sesuai `DATABASE.md` 3.1–3.2 (`branch_id`, `permissions` json, `locked_until`, dst.).
- [x] **3.2 `categories`, `units`, `items`**.
- [x] **3.3 `stock_balances`** (unik `(branch_id, item_id)`) dan **`opening_stocks`** (dengan `source`, `recorded_by` nullable).
- [x] **3.4 `stock_transactions`, `stock_transaction_items`**: dua kolom waktu terpisah, `recorded_by`, `counterparty_name`, `receiver_name`, status dan kolom pembatalan.
- [x] **3.5 `stock_movements`** (tipe termasuk `opening_correction`) dan **`stock_adjustments`** (dengan `kind`).
- [x] **3.6 `daily_stock_summaries`** (unik `(branch_id, item_id, summary_date)`, kolom stok awal + sumber, total dan jumlah, `closing_qty`).
- [x] **3.7 `transaction_sequences`, `activity_logs`**.
- [x] **3.8 Tabel bawaan**: `sessions` (**wajib**, `SESSION_DRIVER=database`) dan `cache`. Hapus migration `password_reset_tokens`, `jobs`, `failed_jobs`, `job_batches`.
- [x] **3.9 Jalankan `php artisan migrate`**; periksa foreign key, indeks, `DECIMAL(15,3)`.
- [x] **3.10 Seeder idempoten**: `BranchSeeder` (cabang `PST`), `CategorySeeder`, `UnitSeeder`.
- [x] **3.11 Konfigurasi `DEFAULT_OPENING_STOCK=100`** (config `stock.default_opening`).
- [x] **3.12 Perintah Owner pertama** (`php artisan app:create-owner`): input interaktif; `must_change_password = true`; tanpa password tetap di kode/README; tidak menimpa akun yang ada.
- [x] **3.13 `DemoSeeder` (opsional)**: hanya `local`, password acak, cabang kedua contoh.

---

## 4. Autentikasi, Izin, dan Cakupan Cabang `[FR-01] [NFR-02]` (W)

- [x] **4.1 Halaman login** (username/password), logout, pesan Indonesia.
- [x] **4.2 Tolak akun nonaktif dan terkunci** (`locked_until` di masa depan).
- [x] **4.3 Kunci otomatis**: 5 kali gagal → `locked_until` = sekarang + 15 menit; reset saat berhasil; catat `login_failed` dan `account.locked`.
- [x] **4.4 Wajib ganti password** bila `must_change_password = true`.
- [x] **4.5 Peran dan izin**: middleware/gate/policy untuk `owner`, `admin`, `pic`; izin Admin dari `permissions` (`manage_items`, `manage_stock`, `record_transactions`, `view_reports`, `export_reports`; `export_reports` memerlukan `view_reports`); setiap route divalidasi di backend.
- [x] **4.6 Cakupan cabang**: global scope/policy sesuai `DATABASE.md` bagian 5; `branch_id` diambil dari akun.
- [x] **4.7 Sesi dan pengamanan**: rate limiting login, sesi ±30 menit idle, CSRF, password min. 8 karakter.
- [x] **4.8 Prosedur pemulihan akun Owner** (perintah artisan dari komputer pengembang ke database produksi) dan dokumentasinya.
- [ ] **4.9 Uji akses dan cakupan**: URL langsung ditolak sesuai peran/izin; PIC cabang A tidak melihat data cabang B.

---

## 5. Layout, Aset Ringan, dan Kesetaraan Lintas Perangkat `[NFR-03] [NFR-04]` (W)

- [x] **5.1 Design system**: merah sebagai warna utama; hijau masuk, merah keluar/peringatan; kontras cukup.
- [x] **5.2 Layout responsif mobile-first**: HP satu kolom dan menu ringkas; laptop dengan sidebar; satu codebase.
- [x] **5.3 Aset ringan**
  - Tanpa PNG/JPG pada antarmuka (selain favicon kecil); ikon **SVG inline**.
  - Tanpa animasi berat; hanya transisi CSS sederhana, hormati `prefers-reduced-motion`.
  - Font sistem; Tailwind produksi; JavaScript seminimal mungkin.
  - Pustaka grafik dimuat hanya pada halaman yang membutuhkannya.
  - Target ukuran muat awal ≲ 300 KB (terkompresi); aset dapat di-cache.
- [x] **5.4 Komponen reusable**: header, navigasi, kartu statistik, tabel (menjadi kartu di layar kecil), form, badge, modal konfirmasi, alert, pagination, empty state.
- [x] **5.5 Form multi-item** yang nyaman di HP (target sentuh ≥ 44 px, tanpa fungsi hanya-hover).
- [x] **5.6 Halaman error** (403, 404, 500, data kosong) tanpa stack trace.
- [x] **5.7 Menu dinamis** menurut peran, izin, dan cakupan cabang.
- [ ] **5.8 Daftar periksa kesetaraan fitur**: tabel fitur × perangkat (Android, laptop); tidak boleh ada fitur yang hanya ada di satu perangkat.

---

## 6. Manajemen Akun dan Pembatasan Autentikasi `[FR-02]` (W)

- [x] **6.1 Daftar pengguna**: Owner melihat Admin dan PIC; Admin melihat PIC dalam cakupannya; pencarian dan filter.
- [x] **6.2 Buat akun**: Owner membuat Admin atau PIC; Admin hanya PIC; password sementara ditampilkan **sekali**; PIC wajib `branch_id`.
- [x] **6.3 Ubah data dan nonaktifkan/aktifkan** (tidak dihapus permanen).
- [x] **6.4 Reset password**: Owner mereset Admin dan PIC; Admin mereset PIC.
- [x] **6.5 Buka kunci akun** oleh atasan.
- [x] **6.6 Paksa logout**: hapus sesi pengguna (`sessions.user_id`) dan rotasi `remember_token`.
- [x] **6.7 Penetapan cabang** PIC dan Admin.
- [x] **6.8 Izin Admin (Owner)**: form izin opsional; Admin baru tanpa izin.
- [x] **6.9 Larangan**: tidak dapat menonaktifkan diri sendiri; Owner tidak dapat dinonaktifkan; Admin tidak dapat mengelola Admin/Owner.
- [x] **6.10 Catat ke `activity_logs`** (tanpa password).
- [x] **6.11 Uji**: Admin tanpa izin tetap dapat mengelola PIC tetapi tidak dapat membuka stok/laporan.

---

## 7. Pengelolaan Barang `[FR-03]` (W)

- [x] **7.1 Daftar barang** (semua peran): nama, kategori, satuan, izin desimal, stok minimum cabang, stok terakhir, status, label **"stok awal bawaan"**; pencarian, filter, pagination.
- [x] **7.2 Tambah/ubah barang** (Owner atau Admin berizin `manage_items`): nama unik, kategori hanya Bahan/Plastik.
- [x] **7.3 Aktifkan barang di cabang** (lihat 8.1): stok minimum per cabang tidak negatif.
- [x] **7.4 Nonaktifkan/aktifkan**: tidak dihapus permanen; barang nonaktif tidak muncul di transaksi baru.
- [x] **7.5 Kunci perubahan satuan** setelah ada pergerakan.
- [x] **7.6 Catat ke `activity_logs`.**

---

## 8. Stok Awal dan Ringkasan Harian `[FR-04] [FR-07]` (W)

- [x] **8.1 Aktivasi barang di cabang** (satu `DB::transaction()`): buat `stock_balances`; buat `opening_stocks` dengan jumlah yang diisi (`source = manual`) atau **nilai bawaan 100** (`source = default`) bila kosong; buat ledger `opening`; buat baris `daily_stock_summaries` hari ini (`opening_source` = `initial` atau `default`); catat log.
- [x] **8.2 Label "stok awal bawaan, belum dikonfirmasi"** pada daftar barang dan dashboard (query `DATABASE.md` 7.7).
- [x] **8.3 Layanan `ensureSummaries`**: membuat baris hari-hari yang terlewat (`opening_qty` = `closing_qty` sebelumnya, sumber `carried`, total 0); dipanggil setiap akses data hari berjalan dan sebelum penulisan stok; **idempoten** dan aman saat bersamaan (tahan duplikat lewat unik `(branch_id, item_id, summary_date)`). Tidak memakai cron.
- [x] **8.4 Hari ditutup tidak dapat diubah**: guard terpusat yang menolak setiap penulisan pada baris `summary_date` < hari ini (WIB).
- [x] **8.5 Set stok awal hari** (Owner atau Admin berizin `manage_stock`)
  - Hanya hari berjalan; alasan wajib.
  - Hanya bila barang tidak memiliki pergerakan lain hari itu; selain itu tolak dan arahkan ke penyesuaian stok.
  - Simpan `stock_adjustments` (`kind = opening_correction`) dan ledger `opening_correction`; perbarui `opening_qty`, `closing_qty`, `opening_source = manual`, pelaku/alasan/waktu; catat log nilai lama→baru.
- [x] **8.6 Pembaruan ringkasan dalam transaksi yang sama** dengan ledger dan saldo (dipakai fase 9–10).
- [ ] **8.7 Uji**: bawaan 100; inisiasi manual; pergantian hari (stok awal otomatis); lompat beberapa hari tanpa transaksi; set stok awal diterima/ditolak; hari lampau tidak dapat diubah; query rekonsiliasi `DATABASE.md` 7.2 dan 7.3 kosong.

---

## 9. Transaksi Barang Masuk dan Keluar `[FR-05] [FR-06]` (W)

- [x] **9.1 Penomoran** `TRX-{KODE_CABANG}-{IN|OUT}-{YYYYMMDD}-{0001}` dengan `transaction_sequences` dan `lockForUpdate`.
- [x] **9.2 Form barang masuk** (PIC; Admin berizin `record_transactions`): waktu transaksi otomatis dan **hanya dapat disesuaikan dalam hari berjalan**; waktu pencatatan diisi server; pengantar dan penerima wajib; keterangan opsional; multi-item; **PIC otomatis dari akun login**.
- [x] **9.3 Form barang keluar**: pengambil, penerima, keterangan wajib; multi-item.
- [x] **9.4 Service posting transaksi** (satu service)
  - Satu `DB::transaction()`: header, item, ledger (dengan stok sebelum/sesudah), saldo, **ringkasan harian** (total dan jumlah kali), log.
  - `lockForUpdate` berurutan menurut `item_id`; retry bila deadlock.
  - Stok minus ditolak; item gagal membatalkan seluruh transaksi.
- [ ] **9.5 Uji transaksi**: masuk; keluar; keluar dua kali (total 15, frekuensi 2); multi-item; barang nonaktif; pecahan pada barang non-desimal; tanggal kemarin/besok ditolak; stok tidak cukup; item kedua gagal (tidak berubah sebagian); dua perangkat bersamaan **pada database produksi pilihan**.

---

## 10. Koreksi `[FR-08]` (W)

- [x] **10.1 Pembatalan transaksi** (Owner atau Admin berizin `manage_stock`): alasan wajib; **hanya transaksi hari berjalan**; status `void`; ledger `void_reversal`; saldo kembali; **total dan jumlah kali pada ringkasan hari itu dikurangi**; ditolak bila saldo menjadi minus.
- [x] **10.2 Penyesuaian stok**: tampilkan stok sistem; isi hasil hitung fisik dan alasan wajib; simpan `stock_adjustments` (`kind = adjustment`), ledger `adjustment`, dan perbarui `total_adjustment`, `count_adjustment`, `closing_qty`; modal konfirmasi; log.
- [x] **10.3 Koreksi hari yang sudah ditutup** dilakukan sebagai penyesuaian hari berjalan (bukan mengubah hari lampau); jelaskan di UI.
- [ ] **10.4 Uji**: pembatalan hari ini berhasil dan hasil ringkasan benar; pembatalan hari lampau ditolak; penyesuaian selisih negatif/positif/nol; alasan kosong ditolak.

---

## 11. Dashboard dan Laporan Stok Akhir `[FR-09]` (W)

- [x] **11.1 Dashboard Owner/Admin**: total barang aktif; ringkasan stok per kategori dengan satuan; barang ≤ stok minimum; barang stok awal bawaan; ringkasan hari ini (masuk, keluar, jumlah kali); grafik bulanan; aktivitas terbaru; penyesuaian/pembatalan terbaru (sesuai izin); akun terkunci/perlu reset.
- [x] **11.2 Dashboard PIC**: ringkas, dengan pintasan catat masuk dan keluar.
- [x] **11.3 Laporan stok akhir** per cabang.
- [x] **11.4 Laporan mutasi** per periode dari `daily_stock_summaries` dengan filter (tanggal, cabang, barang, kategori, jenis, PIC).
- [x] **11.5 Ekspor PDF (wajib)**: hanya Owner dan Admin berizin `export_reports`; dibuat di memori dan dikirim langsung (tanpa menyimpan berkas); rentang dibatasi (mis. 31 hari/berkas). Excel opsional.
- [x] **11.6 Pembatasan unduhan di backend**: PIC tidak dapat mengakses route ekspor.
- [ ] **11.7 Rekonsiliasi laporan** dengan riwayat dan ringkasan harian.

---

## 12. Akuntabilitas dan Keterlacakan `[NFR-01]` (D)

- [x] **12.1 Riwayat transaksi**: nomor, cabang, waktu transaksi, waktu pencatatan, jenis, barang, jumlah, stok sebelum/sesudah (dari ledger), pengantar/pengambil, penerima, PIC penginput, keterangan, status; filter; detail multi-item.
- [x] **12.2 Log aktivitas**: Owner melihat semua; Admin hanya log akun/login PIC dalam cakupan; tanpa tombol ubah/hapus.
- [x] **12.3 Laporan Harian Stok**
  - Pilih tanggal (bawaan hari ini) dan cabang sesuai cakupan.
  - Ringkasan per barang: stok awal + sumber, penambahan (total dan **berapa kali**), pengurangan (total dan **berapa kali**), penyesuaian, stok akhir, status hari **Berjalan/Ditutup** (query `DATABASE.md` 7.4).
  - Rincian per barang: stok sebelum/sesudah, penanggung jawab barang, PIC penginput, status (query 7.5), plus penyesuaian dan koreksi stok awal (pelaksana dan alasan).
  - Dapat dilihat PIC, Admin, Owner; **PIC tanpa tombol unduh dan tanpa route unduh**.
  - Catatan UI bahwa tangkapan layar/cetak browser tidak dapat dicegah sepenuhnya.
- [ ] **12.4 Uji**: nilai laporan cocok dengan ringkasan dan ledger; PIC tidak dapat mengunduh; hari lampau tampil "Ditutup".

---

## 13. Multi-Cabang (antarmuka) `[NFR-05]` (O; rancangan data wajib sejak fase 3)

- [x] **13.1 Manajemen cabang (Owner)**: tambah, ubah, nonaktifkan; kode terkunci setelah ada transaksi.
- [x] **13.2 Pemilih cabang dan Semua Cabang** untuk Owner.
- [x] **13.3 Perbandingan stok antarcabang** (query `DATABASE.md` 7.6).
- [ ] **13.4 Uji dua cabang**: tidak ada kebocoran data antarcabang.

---

## 14. Penerapan di Vercel `[NFR-06] [NFR-08]` (W untuk Mode B)

- [ ] **14.1 Siapkan akun dan paket**: Hobby untuk pengembangan/demo; Pro bila dipakai operasional usaha (keputusan 1.1). Pantau batas pemakaian.
- [ ] **14.2 Siapkan database produksi** (TiDB Cloud Starter via Vercel Marketplace, atau PostgreSQL): buat akun database khusus aplikasi; pilih region dekat region fungsi.
- [x] **14.3 Container**: buat `Dockerfile.vercel` (FrankenPHP + ekstensi PHP yang dibutuhkan), `Caddyfile`, dan `vercel.json` (layanan `runtime: container`, rewrite ke layanan); **jangan memakai runtime komunitas `vercel-php`**.
- [x] **14.4 Aplikasi stateless**: `SESSION_DRIVER=database`, `CACHE_STORE=database` atau `array`, `LOG_CHANNEL=stderr`; tidak ada penyimpanan berkas lokal; PDF dari memori; konfigurasi tidak di-cache saat build image.
- [x] **14.5 Environment variable di Vercel**: `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, kredensial database, `DEFAULT_OPENING_STOCK`; rahasia tidak masuk repository.
- [x] **14.6 Migration sebagai langkah rilis terpisah** (`php artisan migrate --force` dari CI/komputer pengembang), bukan saat container mulai; seeder dan Owner pertama dijalankan sekali.
- [ ] **14.7 Koneksi database hemat**: jumlah koneksi kecil, timeout idle pendek; uji beberapa permintaan bersamaan.
- [ ] **14.8 HTTPS** dan domain; uji akses dari jaringan seluler.
- [ ] **14.9 Ukur kinerja**: waktu muat halaman utama (termasuk cold start setelah idle) di Android dan laptop; ukuran muat awal; catat untuk Bab 4.4.
- [ ] **14.10 Pencadangan**: aktifkan backup database penyedia, unduh salinan berkala, dan **uji pulih**.
- [ ] **14.11 Tugas terjadwal (hanya bila diperlukan)**: gunakan Vercel Cron yang memanggil endpoint terautentikasi; aplikasi tidak bergantung padanya karena penutupan hari memakai `ensureSummaries`.
- [x] **14.12 Dokumentasikan** langkah deploy ulang dan rollback.

---

## 15. Pengujian Menyeluruh

- [ ] **15.1 Autentikasi**: tiga peran; nonaktif/terkunci ditolak; kunci otomatis dan buka kunci; paksa logout; wajib ganti password; sesi idle; password ter-hash.
- [ ] **15.2 Otorisasi dan izin**: setiap baris tabel PRD 6.4 diuji, termasuk Admin dengan dan tanpa tiap izin, dan URL langsung.
- [ ] **15.3 Cakupan cabang**: PIC/Admin tidak melihat data di luar cakupan.
- [ ] **15.4 Stok awal harian**: skenario 1–7 PRD bagian 17.
- [ ] **15.5 Transaksi dan koreksi**: skenario 8–10 PRD bagian 17; waktu pencatatan tidak dapat diubah; PIC selalu sama dengan akun login.
- [ ] **15.6 Rekonsiliasi**: query `DATABASE.md` 7.1, 7.2, 7.3 semuanya kosong.
- [ ] **15.7 Laporan Harian Stok**: akurat; PIC dapat melihat tetapi tidak dapat mengunduh.
- [ ] **15.8 Keamanan**: validasi server-side, CSRF, galat tanpa kredensial/stack trace, kredensial hanya di environment variable.
- [ ] **15.9 Stateless**: setelah redeploy, sesi di database tetap valid dan tidak ada data penting di berkas lokal.
- [ ] **15.10 Transaksi bersamaan** pada database produksi pilihan.
- [ ] **15.11 Aset dan kinerja**: tidak ada PNG/animasi besar; ukuran muat awal sesuai target; cold start dicatat.
- [ ] **15.12 Kesetaraan lintas perangkat**: jalankan alur login → catat barang keluar → lihat Laporan Harian Stok di Android dan laptop; isi daftar periksa 5.8; layar uji 360–1366 px (Chrome Android, Chrome/Edge laptop).
- [ ] **15.13 Uji penerimaan dengan Owner, Admin, dan PIC** menggunakan data contoh; catat hasil (Bab 4.3, Tabel 4.2).

---

## 16. Dokumentasi dan Serah Terima

- [x] **16.1 Rapikan kode**: pisahkan controller, service, model, form request, policy/middleware, view; logika stok dan ringkasan harian hanya di service.
- [ ] **16.2 Serah terima akun**: buat Owner asli; Owner membuat Admin dan mengatur izin; Admin membuat PIC; tidak ada password demo tersisa.
- [ ] **16.3 Konfirmasi stok awal nyata**: bersama Owner/Admin ganti stok awal bawaan 100 dengan hasil hitung fisik **sebelum operasional**.
- [ ] **16.4 Pelatihan singkat** Owner, Admin, PIC (termasuk membaca Laporan Harian Stok dan aturan hari ditutup).
- [x] **16.5 Perbarui `README.md`**: persyaratan, database lokal, `.env`, migration/seeder, Owner pertama, deploy Vercel, environment variable, backup/restore, pemulihan akun Owner, batas paket Vercel.
- [ ] **16.6 Pemeriksaan akhir**: semua test lulus; `npm run build` sukses; tidak ada error migration/route/view; tidak ada `.env` atau kredensial di repository; kriteria penerimaan PRD terpenuhi.
- [ ] **16.7 Ringkasan serah terima**: fitur selesai, cara menjalankan, keputusan paket dan database, keterbatasan, fitur yang turun ke pengembangan lanjutan.

---

## 17. Perintah Pengembangan

```bash
# Periksa versi
php -v
php artisan --version

# Pasang dependency
composer install
npm install

# Migration dan seeder (cabang, kategori, satuan)
php artisan migrate
php artisan db:seed

# Buat akun Owner pertama (tugas 3.12)
php artisan app:create-owner

# Test dan build
php artisan test
npm run build

# Uji container lokal dan deploy (Vercel CLI)
vercel dev -L
vercel deploy          # preview
vercel deploy --prod   # produksi

# Mode pengembangan lokal
php artisan serve
npm run dev
```

Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data penting. Jalankan migration produksi sebagai langkah terpisah, bukan saat container mulai.

---

## 18. Definisi Selesai (Definition of Done)

- [ ] FR-01 s.d. FR-09 berfungsi dan lulus pengujian.
- [ ] Tiga peran login dengan akun masing-masing; kunci otomatis, buka kunci, paksa logout bekerja; izin opsional Admin diuji.
- [ ] Stok awal bawaan 100, stok awal otomatis harian, dan set stok awal hari berfungsi sesuai aturan; hari yang ditutup tidak dapat diubah.
- [ ] Ringkasan harian menampilkan total dan jumlah kali penambahan/pengurangan yang benar.
- [ ] Setiap transaksi menampilkan stok sebelum/sesudah, penanggung jawab barang, dan PIC penginput.
- [ ] Stok tidak pernah minus; pembatalan dan penyesuaian tercatat tanpa menghapus riwayat.
- [ ] Rekonsiliasi (saldo vs ledger, rumus harian, kesinambungan stok awal) bersih.
- [ ] PIC dapat melihat Laporan Harian Stok tetapi tidak dapat mengunduh laporan apa pun.
- [ ] Aplikasi berjalan di Vercel, dapat diakses dari mana saja lewat HTTPS, stateless, dan database terpisah.
- [ ] Aset ringan sesuai target; semua fitur setara di Android dan laptop.
- [ ] Backup diuji pulih; README lengkap; tidak ada kredensial di repository.
- [ ] NFR-01 dan NFR-05 dikerjakan atau dinyatakan sebagai pengembangan lanjutan di laporan.
- [ ] Laporan KP sudah disinkronkan dengan PRD (Lampiran A).

**Akhir TASKS BASO STOCK — Versi 4.0**
