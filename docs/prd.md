# PRD — BASO STOCK

**Versi:** 4.0 (revisi dari 3.0)
**Tanggal:** 9 Desember 2026
**Status:** Draft requirement untuk implementasi
**Nama aplikasi:** BASO STOCK
**Pengguna:** Owner, Admin, dan PIC (Penanggung Jawab) Baso Solo Swalayan

---

## 0. Hierarki Dokumen dan Ringkasan Perubahan

### 0.1 Aturan penyelesaian perselisihan informasi

**Laporan Kerja Praktik adalah referensi utama.** Urutan prioritas:

1. Laporan Kerja Praktik (final)
2. `prd.md`
3. `DATABASE.md`
4. `TASKS.md`

Jika dua dokumen berbeda, ikuti dokumen berprioritas lebih tinggi dan catat perbedaannya. Butir PRD yang belum tertulis di laporan ada di **Lampiran A** dan harus dimasukkan ke laporan agar selaras.

### 0.2 Perubahan dari versi 3.0

| # | Perubahan | Alasan |
|---|---|---|
| 1 | **Mode B menjadi keputusan final**: aplikasi dideploy ke cloud (Vercel) dan dapat diakses dari mana saja. Mode A (server di PC toko) dihapus. Batasan "PC low-end" dan "unggah 20 Mbps" tidak lagi menjadi kendala server. | Keputusan tim. |
| 2 | Laravel dijalankan di Vercel sebagai **container (Docker + FrankenPHP)**; database berada di layanan terpisah; aplikasi dibuat **stateless**. | Vercel tidak menyediakan runtime PHP sendiri; lihat bagian 4. |
| 3 | **Aset front end diminimalkan** (tanpa PNG/animasi berat) dan UI/UX **setara fiturnya di laptop dan Android**. | Permintaan tim; kinerja dan kenyamanan lintas perangkat. |
| 4 | **Stok awal harian**: setiap hari memiliki stok awal. Sumbernya: bawaan **100** pada inisiasi pertama bila belum diisi, otomatis dari stok akhir hari sebelumnya, atau diset manual oleh Owner/Admin untuk koreksi. | Penjelasan tim. |
| 5 | **Laporan Harian Stok** menggantikan "Laporan Penanggung Jawab": stok awal hari, total dan **frekuensi** penambahan, total dan frekuensi pengurangan, stok sebelum/sesudah setiap transaksi, penanggung jawab barang, dan PIC penginput. Dapat dilihat PIC, **tidak dapat diunduh**. | Penjelasan tim. |
| 6 | **Hari yang sudah berakhir tidak dapat diubah.** Transaksi hanya pada hari berjalan, pembatalan hanya untuk transaksi hari berjalan, koreksi dilakukan hari berjalan. | Konsekuensi poin 4–5 agar catatan harian tetap benar. |
| 7 | Kebutuhan diklasifikasikan menjadi **fungsional (FR)** dan **nonfungsional (NFR)** (bagian 3). Riwayat, log, Laporan Harian Stok, dan multi-cabang masuk **NFR**. | Keputusan tim untuk tahap rekayasa perangkat lunak. |

---

## 1. Ringkasan Produk

BASO STOCK adalah aplikasi web untuk mengelola persediaan bahan dan barang gudang Baso Solo Swalayan. PIC mencatat barang masuk dan keluar, sistem menghitung stok otomatis, dan Owner memantau stok dari mana saja.

Setiap perubahan stok memiliki **stok sebelum**, **stok sesudah**, **penanggung jawab barang** (pengantar/pengambil dan penerima), dan **PIC penginput**. Setiap hari memiliki **stok awal**, total dan frekuensi penambahan, total dan frekuensi pengurangan, serta stok akhir. Hari yang sudah berakhir tercatat tetap.

Aplikasi berjalan sebagai web yang dapat dibuka dari laptop maupun Android dengan fitur yang sama. Data dirancang per cabang; versi pertama dipakai satu cabang.

## 2. Tujuan Produk

1. Mencatat stok awal, barang masuk, dan barang keluar secara terpusat.
2. Menghitung stok akhir setiap barang secara otomatis.
3. Mencatat stok awal, penambahan, pengurangan, dan stok akhir **per hari**.
4. Mencatat penanggung jawab barang dan PIC penginput pada setiap transaksi.
5. Memungkinkan Owner memantau stok dan laporan dari mana saja.
6. Membatasi akses melalui autentikasi dan peran (Owner, Admin, PIC).
7. Mencegah stok minus dan menjaga riwayat tidak hilang.
8. Nyaman dan setara fiturnya di laptop dan Android; siap dipakai cabang lain.

## 3. Klasifikasi Kebutuhan

Prioritas: **W** = wajib, **D** = disarankan (dikerjakan; bila waktu KP tidak cukup turun menjadi pengembangan lanjutan), **O** = opsional.

### 3.1 Kebutuhan fungsional (FR)

| ID | Kebutuhan | Prioritas |
|---|---|:---:|
| FR-01 | Autentikasi (login, logout, ganti password, kunci akun otomatis) | W |
| FR-02 | Pengelolaan akun PIC/Admin dan pembatasan autentikasi (nonaktif, reset, buka kunci, paksa logout, izin Admin) | W |
| FR-03 | Pengelolaan data barang (kategori Bahan/Plastik, satuan, aturan desimal, stok minimum) | W |
| FR-04 | Stok awal: inisiasi (bawaan 100), stok awal harian otomatis, set stok awal hari oleh Owner/Admin | W |
| FR-05 | Transaksi barang masuk (multi-item, PIC otomatis, stok sebelum/sesudah) | W |
| FR-06 | Transaksi barang keluar (multi-item, PIC otomatis, stok sebelum/sesudah, tolak stok minus) | W |
| FR-07 | Perhitungan stok otomatis dan ringkasan harian (stok awal, jumlah dan frekuensi masuk/keluar, stok akhir) | W |
| FR-08 | Koreksi: pembatalan transaksi (hari berjalan) dan penyesuaian stok | W |
| FR-09 | Dashboard pemantauan stok dan laporan stok akhir (unduh PDF untuk yang berhak) | W |

> Pencatatan data riwayat (stok sebelum/sesudah, PIC, waktu) adalah bagian FR-05 s.d. FR-07 dan **wajib**. Yang masuk NFR adalah **halaman/laporan untuk melihatnya**.

### 3.2 Kebutuhan nonfungsional (NFR)

| ID | Kebutuhan | Prioritas |
|---|---|:---:|
| NFR-01 | **Akuntabilitas dan keterlacakan**: halaman riwayat transaksi, log aktivitas, dan **Laporan Harian Stok** (dilihat PIC, tidak dapat diunduh) | D |
| NFR-02 | Keamanan (autentikasi, otorisasi di backend, cakupan cabang, HTTPS, pengamanan akses internet) | W |
| NFR-03 | Kinerja dan aset ringan (tanpa PNG/animasi berat, halaman kecil) | W |
| NFR-04 | Usability dan kesetaraan fitur lintas perangkat (laptop dan Android) | W |
| NFR-05 | Skalabilitas: **siap multi-cabang** (data per cabang). Antarmuka manajemen cabang dan tampilan lintas cabang | D (data W; UI O) |
| NFR-06 | Ketersediaan dan aksesibilitas dari mana saja (cloud), serta pencadangan | W |
| NFR-07 | Keandalan dan konsistensi data (atomik, penguncian, rekonsiliasi) | W |
| NFR-08 | Portabilitas dan keterpeliharaan (container, konfigurasi lewat environment) | D |

## 4. Teknologi dan Penerapan

### 4.1 Teknologi

| Bagian | Ketentuan |
|---|---|
| Backend | Laravel 12, PHP 8.2 atau lebih baru |
| Frontend | Blade dan Tailwind CSS (build produksi), JavaScript seminimal mungkin |
| Database | MySQL-kompatibel (rekomendasi: TiDB Cloud Starter melalui Vercel Marketplace) atau PostgreSQL (misalnya Neon). Keputusan di bagian 18 |
| Pengembangan lokal | XAMPP (MySQL) dan `php artisan serve`; XAMPP **hanya untuk pengembangan** |
| Penerapan | Vercel, container (Docker + FrankenPHP) |
| Ekspor | PDF dibuat di memori dan dikirim langsung (tanpa menyimpan berkas); Excel opsional |
| Bahasa dan zona waktu | Indonesia; `Asia/Jakarta` (WIB) |

### 4.2 Aturan penerapan di Vercel

Hasil pemeriksaan dokumentasi (Desember 2026): Vercel tidak memiliki runtime PHP bawaan; Laravel dijalankan sebagai **container** (Dockerfile + FrankenPHP). Runtime komunitas `vercel-php` tidak didukung Vercel dan **tidak digunakan**.

Karena container Vercel tidak menyimpan berkas secara permanen, aplikasi **harus stateless**:

- **Sesi** disimpan di database (`SESSION_DRIVER=database`), bukan di berkas.
- **Cache** memakai database atau `array`; **log** ke `stderr` (`LOG_CHANNEL=stderr`).
- Tidak ada unggah berkas lokal; PDF dikirim dari memori.
- Konfigurasi dan rahasia (`APP_KEY`, kredensial database) lewat **environment variable** Vercel; konfigurasi tidak di-cache pada saat build image.
- **Tanpa antrean/worker latar** dan tanpa `schedule:work`. Penutupan hari tidak memerlukan cron (bagian 9.3); bila perlu tugas terjadwal, gunakan Vercel Cron yang memanggil endpoint terautentikasi.
- **Migration dijalankan sebagai langkah rilis terpisah** (dari CI atau komputer pengembang), bukan saat container mulai.
- Koneksi database dibuka seperlunya dan dijaga sedikit karena setiap instance fungsi dapat membuka koneksi sendiri; pilih **region fungsi dan database yang berdekatan** (idealnya Asia Tenggara bila tersedia).
- Wajib HTTPS (disediakan platform); aktifkan `APP_DEBUG=false`.

### 4.3 Paket Vercel dan biaya

- Paket **Hobby** gratis tetapi **hanya untuk penggunaan personal nonkomersial**. Penggunaan komersial memerlukan paket **Pro** atau Enterprise. Hobby cocok untuk pengembangan, demo, dan pengujian KP; **operasional nyata oleh Baso Solo Swalayan (usaha)** memerlukan Pro (berbayar bulanan; cek harga terkini di halaman harga Vercel).
- Melebihi batas pemakaian Hobby dapat menghentikan penggunaan fitur sementara.
- Vercel bukan satu-satunya pilihan dan belum tentu termurah untuk Laravel. Karena aplikasi dibuat berbasis container dan environment variable, ia dapat dipindah ke hosting lain tanpa mengubah kode (NFR-08).

### 4.4 Persiapan database lokal (pengembangan)

- Jalankan MySQL XAMPP; buat database `baso_stock` secara aman (`CREATE DATABASE IF NOT EXISTS`, tanpa `DROP`).
- Isi `.env` lokal; jangan commit `.env`.
- Uji **penguncian dan transaksi bersamaan** juga pada database produksi pilihan (TiDB/Neon), bukan hanya pada MySQL lokal.

## 5. Ruang Lingkup

### 5.1 Termasuk (FR-01 s.d. FR-09)

Login dan peran; manajemen akun dan pembatasan autentikasi; data barang; stok awal dan stok awal harian; transaksi masuk/keluar multi-item; perhitungan stok otomatis dan ringkasan harian; pembatalan dan penyesuaian; dashboard; laporan stok akhir.

### 5.2 Termasuk sebagai NFR (dikerjakan; turun ke pengembangan lanjutan bila waktu KP tidak cukup)

Halaman riwayat transaksi, log aktivitas, Laporan Harian Stok (dapat dilihat PIC), dan antarmuka multi-cabang (manajemen cabang, pemilih cabang, tampilan Semua Cabang). **Rancangan data per cabang tetap wajib sejak awal.**

### 5.3 Tidak termasuk

Integrasi kasir/akuntansi/pembelian, harga dan nilai persediaan, notifikasi WhatsApp/SMS/email, mode offline.

### 5.4 Pengembangan lanjutan

Persetujuan Owner untuk koreksi, opname bulanan, impor Excel, backup dalam aplikasi, notifikasi dalam aplikasi, autentikasi dua langkah untuk Owner, PWA (pasang di layar utama), mode offline, jadwal penugasan PIC.

## 6. Peran, Hak Akses, dan Autentikasi

### 6.1 Peran

| Peran | Posisi | Tugas utama |
|---|---|---|
| **Owner** | Pemilik | Memantau stok dan laporan dari mana saja; mengelola akun Admin dan izinnya; melihat log; mengelola cabang. |
| **Admin** | Tangan kedua Owner | **Mengelola akun PIC dan pembatasan autentikasi.** Stok, transaksi, dan laporan hanya jika diberi izin oleh Owner. |
| **PIC** | Pegawai penanggung jawab | Mencatat barang masuk dan keluar; melihat stok, riwayat, dan Laporan Harian Stok; tidak dapat mengunduh. |

### 6.2 Cakupan cabang

Owner: semua cabang. Admin: satu cabang atau semua (ditetapkan Owner). PIC: tepat satu cabang. Cakupan dipaksa di backend pada setiap query dan aksi.

### 6.3 Izin opsional Admin

Admin baru dibuat tanpa izin opsional. Owner mengaturnya per akun.

| Kode izin | Memberi hak |
|---|---|
| `manage_items` | Menambah/mengubah/menonaktifkan barang |
| `manage_stock` | Set stok awal (inisiasi dan harian), penyesuaian stok, pembatalan transaksi |
| `record_transactions` | Mencatat barang masuk dan keluar |
| `view_reports` | Melihat laporan stok dan mutasi |
| `export_reports` | Mengunduh laporan (memerlukan `view_reports`) |

### 6.4 Tabel hak akses

| Fitur | Owner | Admin | PIC |
|---|:---:|:---:|:---:|
| Login, ganti password sendiri | Ya | Ya | Ya |
| Dashboard stok (sesuai cakupan) | Ya (semua cabang) | Ya | Ya (ringkas) |
| Melihat stok dan riwayat transaksi | Ya | Ya | Ya |
| **Laporan Harian Stok** (lihat) | Ya | Ya | **Ya** |
| Laporan stok akhir dan mutasi (lihat) | Ya | Izin `view_reports` | Stok akhir saja |
| Mengunduh laporan | Ya | Izin `export_reports` | **Tidak** |
| Mencatat barang masuk/keluar | Tidak | Izin `record_transactions` | **Ya** |
| Set stok awal (inisiasi dan harian) | Ya | Izin `manage_stock` | Tidak |
| Penyesuaian stok dan pembatalan transaksi | Ya | Izin `manage_stock` | Tidak |
| Data barang | Ya | Izin `manage_items` | Tidak |
| **Mengelola akun PIC** | Ya | **Ya** | Tidak |
| **Pembatasan autentikasi PIC** (reset, buka kunci, paksa logout, tetapkan cabang) | Ya | **Ya** | Tidak |
| Mengelola akun Admin dan izin Admin | **Ya** | Tidak | Tidak |
| Mengelola cabang | **Ya** | Tidak | Tidak |
| Log aktivitas lengkap | **Ya** | Hanya log akun/login PIC | Tidak |

Owner tidak mencatat transaksi rutin (selaras dengan laporan). Tindakan Owner pada stok selalu tercatat di log.

### 6.5 Aturan autentikasi

- Login dengan **username** dan password; email tidak wajib; password di-hash; minimal 8 karakter.
- Akun baru dan hasil reset memakai **password sementara** dan wajib diganti saat login pertama.
- Reset password dilakukan atasan (Owner mereset Admin dan PIC; Admin mereset PIC), bukan lewat email.
- Akun **dinonaktifkan, bukan dihapus**.
- **Kunci otomatis**: 5 kali gagal berturut-turut mengunci akun 15 menit; atasan dapat membuka lebih awal.
- **Paksa logout**: atasan mengakhiri seluruh sesi aktif PIC (sesi di database).
- Sesi berakhir ±30 menit tidak aktif; rate limiting login; CSRF aktif.
- Developer hanya membuat **akun Owner pertama**; akun lain dibuat dari aplikasi.
- Prosedur pemulihan akun Owner (perintah artisan dijalankan dari komputer pengembang ke database produksi) didokumentasikan.
- Log mencatat login berhasil/gagal, logout, kunci/buka kunci, paksa logout, dan reset password.

## 7. Cabang (NFR-05)

- Cabang memiliki kode unik (contoh `PST`) dan nama; seeder membuat satu cabang awal **Baso Solo Swalayan (Pusat)**.
- Seluruh data operasional membawa `branch_id`.
- Katalog barang **global**; stok minimum dan status aktif **per cabang**.
- Owner dapat memilih cabang atau **Semua Cabang** (bila antarmuka dikerjakan). Admin dan PIC hanya cabangnya.
- Cabang tidak dihapus; kode tidak dapat diubah setelah ada transaksi.

## 8. Pengelolaan Barang (FR-03)

| Field | Ketentuan |
|---|---|
| Nama barang | Wajib, unik |
| Kategori | Wajib: **Bahan** atau **Plastik** (tetap) |
| Satuan | Wajib (kg, g, L, pcs, bks, dst.) |
| Izinkan desimal | Diatur pengelola barang; jumlah divalidasi sesuai aturan ini |
| Status | Aktif/nonaktif (global) |

Per cabang: stok minimum dan status aktif di cabang. Barang tidak dihapus permanen; barang nonaktif tidak muncul pada transaksi baru; satuan terkunci setelah ada pergerakan stok. Stok ≤ stok minimum muncul pada peringatan dashboard.

## 9. Stok Awal dan Ringkasan Harian (FR-04, FR-07)

### 9.1 Stok awal inisiasi

- Saat sebuah barang pertama kali diaktifkan di suatu cabang, ditetapkan **stok awal inisiasi**.
- Owner atau Admin berizin `manage_stock` memasukkan jumlah sebenarnya (disarankan).
- **Jika belum diisi, sistem memakai nilai bawaan 100** (nilai bawaan dapat diubah lewat konfigurasi). Sumbernya ditandai `bawaan`, dan barang tampil dengan label **"stok awal bawaan, belum dikonfirmasi"** pada daftar barang dan dashboard agar tidak terlewat.
- **Peringatan:** nilai 100 adalah angka rekaan sistem dan satuannya berbeda-beda antar barang. Sebelum aplikasi dipakai operasional, Owner/Admin sebaiknya mengganti stok awal setiap barang dengan hasil hitung fisik (9.4).

### 9.2 Stok awal harian

Setiap barang di setiap cabang memiliki satu **ringkasan harian** per tanggal (WIB) berisi:

| Isi | Keterangan |
|---|---|
| Stok awal hari | Dengan **sumber**: `bawaan`, `inisiasi` (diisi manual), `otomatis` (stok akhir hari sebelumnya), atau `manual` (diset untuk koreksi) |
| Total penambahan dan **berapa kali** terjadi | Dari transaksi barang masuk yang valid |
| Total pengurangan dan **berapa kali** terjadi | Dari transaksi barang keluar yang valid |
| Penyesuaian stok (bersih) dan berapa kali | Dari penyesuaian stok |
| Stok akhir hari | Stok awal + penambahan − pengurangan ± penyesuaian |

Aturan:

- Stok awal hari berikutnya **terisi otomatis** dari stok akhir hari sebelumnya.
- Transaksi yang dibatalkan **tidak dihitung** pada total dan frekuensi (tetap tampil di riwayat dengan status dibatalkan).
- Jumlah penambahan dan pengurangan dihitung per **transaksi** (satu transaksi multi-item menambah satu kali per barang).

### 9.3 Hari berakhir tidak dapat diubah

- Hari dengan tanggal sebelum hari ini (WIB) dianggap **ditutup**; ringkasannya tidak berubah lagi.
- Karena itu: waktu transaksi hanya dapat disesuaikan **dalam hari berjalan** (tidak ke hari lampau dan tidak ke masa depan); pembatalan hanya untuk transaksi **hari berjalan**.
- Kesalahan pada hari yang sudah ditutup dikoreksi dengan **penyesuaian stok pada hari berjalan** (dengan alasan wajib) dan tampil sebagai penyesuaian hari itu.
- Penutupan hari **tidak memerlukan cron**: baris ringkasan hari-hari yang terlewat dibuat otomatis (stok awal = stok akhir hari sebelumnya) saat data hari berjalan pertama kali diakses atau transaksi pertama dicatat.

### 9.4 Set stok awal hari oleh Owner/Admin (koreksi)

- Dilakukan Owner atau Admin berizin `manage_stock`, **alasan wajib**, hanya untuk **hari berjalan**.
- Hanya dapat dilakukan untuk barang yang **belum memiliki pergerakan** pada hari itu. Alasannya: mengubah stok awal setelah ada transaksi akan membuat stok sebelum/sesudah transaksi sebelumnya tidak cocok dengan stok awal yang baru.
- Jika kesalahan ditemukan setelah ada transaksi pada hari itu, gunakan **penyesuaian stok** (tampil terpisah pada ringkasan).
- Hasilnya: stok awal hari berubah, sumber menjadi `manual`, dan pelaku, alasan, serta nilai lama→baru tercatat di log.

## 10. Transaksi Barang Masuk dan Keluar (FR-05, FR-06)

### 10.1 Ketentuan

- Pencatat utama **PIC**; Admin hanya bila berizin `record_transactions`.
- Satu transaksi dapat berisi beberapa barang pada **satu cabang**.
- Nomor unik: `TRX-{KODE_CABANG}-{IN|OUT}-{YYYYMMDD}-{0001}`.
- **Waktu transaksi** (dapat disesuaikan hanya dalam hari berjalan) dan **waktu pencatatan** (otomatis server, tidak dapat diubah) disimpan terpisah.
- **PIC penginput terisi otomatis** dari akun login dan tidak dapat diubah.
- Transaksi tidak dapat diedit atau dihapus; hanya dapat dibatalkan (hari berjalan).

### 10.2 Data transaksi

| Field | Ketentuan |
|---|---|
| Nomor transaksi, cabang, jenis | Otomatis / dari akun |
| Waktu transaksi, waktu pencatatan | Seperti 10.1 |
| **PIC penginput** | Otomatis dari akun login |
| **Penanggung jawab barang**: pengantar (masuk) / pengambil (keluar) | Wajib, teks bebas |
| Penerima | Wajib, teks bebas |
| Daftar barang | Satu atau lebih item (jumlah sesuai aturan desimal) |
| Keterangan | Wajib untuk barang keluar; opsional untuk barang masuk |

Setiap item menyimpan **stok sebelum** dan **stok sesudah** (dari ledger).

### 10.3 Pembatalan

Alasan wajib; hanya hari berjalan; status menjadi `dibatalkan`; sistem membuat pergerakan pembalik dan mengurangi total/frekuensi pada ringkasan hari itu; ditolak bila membuat stok minus.

## 11. Perhitungan dan Pengendalian Stok (FR-07, FR-08, NFR-07)

**Stok akhir = stok awal + total masuk − total keluar ± penyesuaian** (per barang per cabang per hari).

- Setiap perubahan dicatat di **ledger** dengan saldo sebelum dan sesudah; ledger hanya ditambah.
- Saldo terkini per barang per cabang adalah cache yang harus cocok dengan ledger.
- **Stok minus ditolak** tanpa mengubah apa pun.
- Pembaruan memakai database transaction dan `lockForUpdate` (berurutan menurut `item_id`); ringkasan harian diperbarui dalam transaksi yang sama.
- Transaksi multi-item atomik; nomor transaksi tetap unik saat bersamaan.
- **Penyesuaian stok**: pelaksana memasukkan hasil hitung fisik dan alasan wajib; sistem menyimpan stok sistem, stok fisik, selisih, pelaksana, dan waktu.

## 12. Dashboard (FR-09)

| Bagian | Owner | Admin | PIC |
|---|:---:|:---:|:---:|
| Pemilih cabang / Semua Cabang (bila UI cabang dikerjakan) | Ya | Sesuai cakupan | Tidak |
| Total jenis barang aktif | Ya | Ya | Ya |
| Ringkasan stok per kategori dengan satuan | Ya | Ya | Ya |
| Barang ≤ stok minimum | Ya | Ya | Ya |
| Barang dengan **stok awal bawaan** belum dikonfirmasi | Ya | Izin `manage_stock` | Tidak |
| Ringkasan hari ini (masuk, keluar, jumlah kali) | Ya | Ya | Ya |
| Grafik masuk/keluar per bulan | Ya | Ya | Tidak |
| Aktivitas terbaru | Ya | Ya | Ya |
| Penyesuaian dan pembatalan terbaru | Ya | Izin `manage_stock` | Tidak |
| Akun terkunci / perlu reset | Ya | Ya | Tidak |
| Pintasan catat transaksi | Tidak | Izin `record_transactions` | Ya |

Dashboard tidak menjumlahkan satuan berbeda.

## 13. Laporan Stok Akhir dan Ekspor (FR-09)

- **Laporan stok akhir**: barang, kategori, satuan, stok akhir, stok minimum, status; sesuai cakupan cabang.
- **Laporan mutasi** per periode: dari ringkasan harian (stok awal periode, total dan frekuensi masuk/keluar, penyesuaian, stok akhir).
- Filter: tanggal/periode, cabang, barang, kategori, jenis, PIC.
- Ekspor **PDF** (wajib; dibuat di memori, rentang dibatasi misalnya maksimum 31 hari per berkas) dan **Excel** (opsional) hanya untuk Owner dan Admin berizin `export_reports`.

## 14. Kebutuhan Nonfungsional

### 14.1 NFR-01 Akuntabilitas dan keterlacakan

**a. Riwayat transaksi.** Nomor, cabang, waktu transaksi, waktu pencatatan, jenis, barang, jumlah, stok sebelum/sesudah, pengantar/pengambil, penerima, PIC penginput, keterangan, status. Filter tanggal, barang, kategori, jenis, PIC, cabang (Owner).

**b. Log aktivitas.** Login/logout, transaksi, pembatalan, penyesuaian, set stok awal, perubahan barang, pengelolaan akun, kunci/buka kunci, paksa logout, perubahan izin/cabang. Memuat pelaku, aksi, waktu, IP; tidak dapat diubah atau dihapus dari aplikasi.

**c. Laporan Harian Stok.** Per tanggal, cabang, dan barang:

1. **Stok awal hari** dan sumbernya (bawaan/inisiasi/otomatis/manual; bila manual: siapa, alasan, nilai lama→baru).
2. **Penambahan**: total jumlah dan **berapa kali** terjadi.
3. **Pengurangan**: total jumlah dan **berapa kali** terjadi.
4. **Penyesuaian** (bila ada): jumlah bersih, berapa kali, dan pelaksana.
5. **Stok akhir hari**.
6. **Rincian transaksi hari itu**: nomor, waktu transaksi, jenis, jumlah, **stok sebelum**, **stok sesudah**, **penanggung jawab barang** (pengantar/pengambil dan penerima), **PIC penginput**, keterangan, status.
7. Status hari: **Berjalan** atau **Ditutup** (tidak dapat berubah).

Dapat **dilihat** oleh PIC, Admin, dan Owner sesuai cakupan cabang. **PIC tidak dapat mengunduh**: route unduhan ditolak di backend. Pembatasan ini berlaku pada fitur aplikasi; tangkapan layar atau cetak browser tidak dapat dicegah sepenuhnya.

### 14.2 NFR-02 Keamanan

Aturan 6.5; HTTPS; validasi dan otorisasi di backend; cakupan cabang dipaksa pada setiap query (global scope/policy) dan diuji; tanpa kredensial di kode atau repository; galat tanpa stack trace; kredensial database hanya di environment variable Vercel dan akun database khusus aplikasi; Autentikasi dua langkah untuk Owner sangat disarankan (lanjutan).

### 14.3 NFR-03 Kinerja dan aset ringan

- **Tanpa gambar PNG/JPG** pada antarmuka selain favicon kecil; ikon berupa **SVG inline**; **tanpa animasi** berat (hanya transisi CSS sederhana dan boleh dimatikan lewat `prefers-reduced-motion`).
- **Font sistem** (tanpa web font), Tailwind produksi, JavaScript seminimal mungkin, grafik memakai pustaka ringan yang dimuat hanya pada halaman yang membutuhkannya.
- Ukuran muat awal halaman ≲ 300 KB setelah kompresi (dapat diuji) dan aset dapat di-cache.
- Daftar dan laporan selalu berpaginasi (25 baris bawaan); tanpa N+1 query; indeks sesuai `DATABASE.md`.
- Halaman umum terbuka < 2 detik pada jaringan seluler biasa setelah instance aktif. **Fungsi serverless dapat mengalami jeda mulai (cold start) setelah idle**; ukur dan catat, jangan menganggapnya selalu secepat server menyala terus.
- Tanpa polling rapat (paling cepat tiap 30 detik, atau tidak sama sekali).

### 14.4 NFR-04 Usability dan kesetaraan lintas perangkat

- **Satu aplikasi web responsif**; **semua fitur tersedia di laptop dan Android**, dengan hasil dan hak akses yang sama saat pengguna berganti perangkat. Tidak ada fitur yang hanya tersedia di satu jenis perangkat.
- Mobile-first: target sentuh ≥ 44 px, tidak ada fungsi yang hanya bisa lewat hover, form transaksi nyaman diisi satu tangan, tabel berubah menjadi kartu atau dapat di-scroll horizontal di layar kecil.
- Navigasi dan istilah konsisten; data tidak disimpan di perangkat, sehingga berpindah perangkat cukup login ulang.
- Rentang layar uji: 360 px sampai 1366 px; browser uji: Chrome di Android dan Chrome/Edge di laptop.
- Label dan pesan berbahasa Indonesia; konfirmasi sebelum tindakan penting; warna utama merah, hijau untuk masuk, merah untuk keluar/peringatan, dengan kontras yang cukup.

### 14.5 NFR-05 Skalabilitas (siap multi-cabang)

Rancangan data per cabang (bagian 7) wajib. Antarmuka manajemen cabang, pemilih cabang, tampilan Semua Cabang, dan perbandingan antarcabang berprioritas opsional.

### 14.6 NFR-06 Ketersediaan, akses, dan pencadangan

- Dapat diakses dari mana saja melalui HTTPS.
- Pencadangan database memakai fitur penyedia database dan **salinan berkala yang diunduh**; prosedur pulih diuji sebelum operasional. Salinan tidak hanya disimpan pada penyedia yang sama.
- Bila internet pengguna terputus, pencatatan tidak dapat dilakukan (mode offline tidak termasuk).
- Batas pemakaian paket Vercel dipantau (bagian 4.3).

### 14.7 NFR-07 Keandalan dan konsistensi data

Foreign key; transaksi database atomik; `DECIMAL(15,3)`; ledger append-only; rekonsiliasi saldo dan ringkasan harian dapat dicek dengan query di `DATABASE.md`; data barang, akun, cabang, dan transaksi tidak dihapus permanen.

### 14.8 NFR-08 Portabilitas dan keterpeliharaan

Konfigurasi hanya lewat environment variable; Dockerfile dan `vercel.json` didokumentasikan; kode dipisah (controller, service, model, form request, policy); logika stok hanya di service; README lengkap.

## 15. Rancangan Data

Rincian di **`DATABASE.md`**. Entitas: `branches`, `users`, `categories`, `units`, `items`, `stock_balances`, `opening_stocks`, `stock_transactions`, `stock_transaction_items`, `stock_movements`, `stock_adjustments`, **`daily_stock_summaries`**, `transaction_sequences`, `activity_logs`.

## 16. Kriteria Penerimaan

1. Aplikasi berjalan di Vercel (container) dan dapat dibuka dari jaringan di luar toko melalui HTTPS.
2. Tiga peran login dengan akun masing-masing; nonaktif/terkunci ditolak; password sementara wajib diganti.
3. Hak akses sesuai tabel 6.4, termasuk izin opsional Admin dan URL langsung.
4. Admin dapat mengelola akun PIC dan pembatasan autentikasi; Admin tanpa izin tidak dapat mengelola stok atau laporan.
5. Barang baru yang stok awalnya tidak diisi mendapat stok awal **100** bersumber `bawaan` dan berlabel belum dikonfirmasi.
6. Stok awal hari berikutnya terisi otomatis dari stok akhir hari sebelumnya.
7. Owner/Admin berizin dapat set stok awal hari ini untuk barang tanpa pergerakan hari itu, dengan alasan; sumber menjadi `manual`; ditolak jika sudah ada pergerakan.
8. Ringkasan harian menampilkan total dan **frekuensi** penambahan dan pengurangan yang benar; transaksi dibatalkan tidak dihitung.
9. Setiap transaksi menampilkan stok sebelum/sesudah, pengantar/pengambil, penerima, dan PIC penginput.
10. Waktu transaksi tidak dapat diubah ke hari lain; hari yang sudah ditutup tidak dapat dimodifikasi; pembatalan hari lampau ditolak.
11. Stok minus ditolak; transaksi multi-item atomik; transaksi bersamaan tidak merusak saldo, diuji pada database produksi pilihan.
12. **Laporan Harian Stok** dapat dilihat PIC dan **tidak dapat diunduh** (route unduhan ditolak).
13. Laporan stok akhir dan PDF hanya untuk yang berhak.
14. Cakupan cabang diuji dengan dua cabang (data cabang A tidak terlihat oleh PIC cabang B).
15. Aset sesuai NFR-03; tidak ada PNG/animasi berat; ukuran muat awal sesuai target.
16. Seluruh fitur tersedia dan berfungsi sama di laptop dan Android (daftar periksa kesetaraan).
17. Rekonsiliasi saldo dan ringkasan harian cocok dengan ledger.
18. Prosedur backup dan pulih diuji.

## 17. Skenario Pengujian Utama

1. **Inisiasi bawaan:** aktifkan barang tanpa mengisi stok awal → stok 100, sumber `bawaan`, label belum dikonfirmasi tampil.
2. **Inisiasi manual:** aktifkan barang dengan stok awal 40 → sumber `inisiasi`.
3. **Barang masuk:** 40 + 20 = 60; stok sebelum 40, sesudah 60; frekuensi masuk hari itu = 1.
4. **Barang keluar dua kali:** keluar 5 dan 10 → total keluar 15, frekuensi keluar 2, stok akhir hari 45.
5. **Ganti hari:** hari berikutnya stok awal otomatis 45 (sumber `otomatis`); ringkasan kemarin tidak berubah.
6. **Set stok awal hari:** barang tanpa pergerakan hari ini diset ke 50 dengan alasan → sumber `manual`, log nilai lama→baru; setelah ada transaksi, set stok awal ditolak.
7. **Penyesuaian di hari ditutup:** koreksi kesalahan kemarin dilakukan sebagai penyesuaian hari ini; ringkasan kemarin tetap.
8. **Pembatalan:** transaksi hari ini dibatalkan → total dan frekuensi berkurang, status dibatalkan; membatalkan transaksi kemarin ditolak.
9. **Waktu transaksi:** mengubah ke tanggal kemarin atau besok ditolak.
10. **Stok minus:** keluar melebihi stok ditolak; item kedua gagal → tidak ada perubahan.
11. **Hak akses:** PIC mengunduh Laporan Harian Stok → ditolak; PIC membuka URL barang/pengguna/log → ditolak; Admin tanpa izin membuka laporan → ditolak.
12. **Autentikasi:** kunci 5 kali gagal; buka kunci oleh Admin; paksa logout; akun nonaktif ditolak.
13. **Cakupan cabang:** PIC cabang A tidak melihat data cabang B.
14. **Bersamaan:** dua perangkat mengeluarkan stok yang sama bersamaan; tidak ada stok minus atau ringkasan harian salah.
15. **Stateless:** setelah instance diganti/di-redeploy, sesi tetap valid (di database) dan tidak ada berkas yang hilang penting.
16. **Lintas perangkat:** alur login → catat barang keluar → lihat Laporan Harian Stok dijalankan di Android dan laptop dengan hasil sama.
17. **Aset:** halaman utama tanpa PNG/animasi besar; ukuran muat awal diukur.
18. **Rekonsiliasi:** query `DATABASE.md` bagian 7 mengembalikan hasil kosong.

## 18. Asumsi dan Keputusan yang Perlu Dikonfirmasi

| # | Hal | Status |
|---|---|---|
| 1 | **Paket Vercel**: Hobby hanya nonkomersial; operasional usaha memerlukan Pro | Putuskan bersama Owner; Hobby untuk KP/demo |
| 2 | **Database produksi**: TiDB Cloud Starter (MySQL-kompatibel) atau PostgreSQL (Neon) | Rekomendasi: TiDB agar sejalan dengan MySQL lokal; uji penguncian di sana |
| 3 | **Nilai bawaan 100** adalah angka rekaan; disarankan Owner mengganti dengan hitung fisik sebelum operasional | Perlu persetujuan Owner |
| 4 | Aturan 9.4 (set stok awal hari hanya bila belum ada pergerakan; selain itu penyesuaian) | Perlu konfirmasi apakah cukup |
| 5 | Transaksi yang terlambat dicatat lewat tengah malam (WIB) tidak dapat memakai tanggal kemarin; dicatat hari ini dengan keterangan, atau dikoreksi dengan penyesuaian | Perlu konfirmasi |
| 6 | Klasifikasi NFR untuk riwayat, log, Laporan Harian Stok, dan UI multi-cabang | Sesuai keputusan tim; dosen pembimbing perlu menyetujui |
| 7 | Admin dapat set stok awal hanya dengan izin `manage_stock` | Perlu konfirmasi |
| 8 | Batas waktu mulai (cold start) dan region Vercel/database yang terdekat | Diukur saat pengujian |

---

## Lampiran A — Butir yang Perlu Disinkronkan ke Laporan

Mengacu aturan 0.1, butir berikut ada di PRD tetapi belum tertulis (atau berbeda) di laporan yang ada saat ini.

| # | Laporan saat ini | PRD v4.0 | Bagian laporan yang diubah |
|---|---|---|---|
| 1 | Pengguna: "Admin/Pegawai" dan "Owner" | Tiga peran: Owner, Admin, PIC | 1.1, 1.3, Bab 3, Bab 4 |
| 2 | "Admin/Pegawai bertugas mengelola data barang serta pencatatan transaksi" | PIC mencatat; Admin mengelola akun PIC dan autentikasi; stok/laporan opsional | 1.3 |
| 3 | Satu lokasi | Siap multi-cabang (NFR) | 1.1, 1.3 |
| 4 | Tidak ada akses jarak jauh | Owner memantau dari mana saja; deployment cloud (Vercel) | 1.1, 1.3, 3.2 |
| 5 | Tidak ada manajemen akun dan autentikasi | Akun individual, izin, kunci akun, paksa logout | 1.2 (Control), 1.3, 1.4 |
| 6 | Mencatat stok awal, masuk, keluar, stok akhir | Ditambah stok awal harian (bawaan 100/otomatis/manual), frekuensi masuk/keluar, hari ditutup | 1.1, 1.3, 1.4 |
| 7 | "Laporan stok akhir" | Laporan Harian Stok (dilihat PIC), laporan mutasi, ekspor PDF | 1.3, 1.4, 4.2 |
| 8 | Tidak ada pembatalan/penyesuaian/log | Pembatalan (hari berjalan), penyesuaian, log aktivitas | 1.3, 4.2 |
| 9 | Judul "**Perencanaan** Aplikasi…" | Cakupan implementasi dan pengujian | Sampul, judul |
| 10 | "Kelompok gudang" | Dua kategori tetap pada satu atau beberapa cabang | 1.1, 1.3 |
| 11 | Tidak menyebut platform dan batas non-fungsional | Vercel (container), aset ringan, kesetaraan laptop/Android, klasifikasi FR/NFR | 3.2, 4.1 |

---

**Akhir PRD BASO STOCK — Versi 4.0**
