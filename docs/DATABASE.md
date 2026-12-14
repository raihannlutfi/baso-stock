# DATABASE — BASO STOCK

**Dokumen acuan:** `prd.md` v4.0 (jika berbeda, ikuti hierarki dokumen PRD bagian 0.1)
**Versi:** 4.0 (revisi dari 3.0)
**Database:** MySQL-kompatibel (rekomendasi TiDB Cloud Starter) atau PostgreSQL; lokal: MySQL XAMPP. Charset `utf8mb4`, engine InnoDB (untuk MySQL).

Perubahan dari 3.0: tambah tabel **`daily_stock_summaries`**; `opening_stocks.source`; `stock_adjustments.kind`; tipe pergerakan **`opening_correction`**; aturan hari ditutup; query Laporan Harian Stok; catatan dialek database.

---

## 1. Daftar Tabel

### 1.1 Tabel aplikasi (14 tabel)

| # | Tabel | Fungsi | Kelompok |
|---|---|---|---|
| 1 | `branches` | Cabang | Master |
| 2 | `users` | Akun Owner, Admin, PIC | Pengguna |
| 3 | `categories` | Kategori tetap: Bahan, Plastik | Master |
| 4 | `units` | Satuan barang | Master |
| 5 | `items` | Katalog barang (global) | Master |
| 6 | `stock_balances` | Saldo, stok minimum, status aktif per barang per cabang | Stok |
| 7 | `opening_stocks` | Stok awal inisiasi (manual atau bawaan 100) | Stok |
| 8 | `stock_transactions` | Header transaksi masuk/keluar | Transaksi |
| 9 | `stock_transaction_items` | Item dalam transaksi | Transaksi |
| 10 | `stock_movements` | Ledger seluruh pergerakan stok | Stok (audit) |
| 11 | `stock_adjustments` | Penyesuaian stok dan koreksi stok awal hari | Stok |
| 12 | **`daily_stock_summaries`** | Ringkasan harian per barang per cabang | Stok |
| 13 | `transaction_sequences` | Penomoran transaksi per cabang | Pendukung |
| 14 | `activity_logs` | Jejak aktivitas | Audit |

### 1.2 Tabel bawaan Laravel

| Tabel | Keterangan |
|---|---|
| `migrations` | Otomatis |
| `sessions` | **Wajib** (`SESSION_DRIVER=database`): container Vercel tidak menyimpan berkas permanen; kolom `user_id` dipakai untuk paksa logout |
| `cache`, `cache_locks` | Jika `CACHE_STORE=database` (juga rate limiting login) |
| `jobs`, `failed_jobs`, `job_batches` | **Tidak dipakai** (tanpa antrean); hapus dari migration |
| `password_reset_tokens` | **Tidak dipakai**; hapus dari migration |

### 1.3 Tidak dibuat pada versi pertama

`responsibility_assignments` (jadwal penugasan, tidak dipilih tim), `correction_requests`, `special_stock_approvals`, `physical_counts`, `notifications`, `backups`, `stock_import_batches`.

---

## 2. Diagram Relasi (ERD)

```mermaid
erDiagram
    branches ||--o{ users : "penugasan (nullable)"
    branches ||--o{ stock_balances : "memiliki"
    branches ||--o{ opening_stocks : "memiliki"
    branches ||--o{ stock_transactions : "terjadi di"
    branches ||--o{ stock_movements : "mencatat"
    branches ||--o{ stock_adjustments : "terjadi di"
    branches ||--o{ daily_stock_summaries : "ringkasan"
    branches ||--o{ transaction_sequences : "penomoran"
    categories ||--o{ items : "mengelompokkan"
    units ||--o{ items : "satuan"
    items ||--o{ stock_balances : "per cabang"
    items ||--o{ opening_stocks : "stok awal"
    items ||--o{ stock_transaction_items : "dipakai di"
    items ||--o{ stock_adjustments : "disesuaikan"
    items ||--o{ stock_movements : "bergerak"
    items ||--o{ daily_stock_summaries : "per hari"
    users ||--o{ stock_transactions : "PIC penginput"
    users ||--o{ stock_adjustments : "pelaksana"
    users ||--o{ opening_stocks : "pengisi (nullable)"
    users ||--o{ daily_stock_summaries : "pengatur stok awal hari"
    users ||--o{ activity_logs : "pelaku"
    stock_transactions ||--|{ stock_transaction_items : "terdiri dari"
    stock_transaction_items ||--o{ stock_movements : "menghasilkan"
    stock_adjustments ||--o| stock_movements : "menghasilkan"
    opening_stocks ||--o| stock_movements : "menghasilkan"
```

---

## 3. Detail Tabel

Tipe kolom mengikuti notasi migration Laravel. Setiap tabel memiliki `id` (bigint unsigned, PK, auto increment) kecuali disebutkan lain. Semua `date` ditentukan menurut **zona waktu WIB** oleh aplikasi.

### 3.1 `branches`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned | PK |
| `code` | string(10) | **Unik**, huruf besar, contoh `PST` |
| `name` | string(100) | Wajib |
| `address` | string(255) | Nullable |
| `is_active` | boolean | Default `true` |
| `created_at`, `updated_at` | timestamp | |

Tidak dihapus permanen; `code` tidak dapat diubah setelah ada transaksi.

### 3.2 `users`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned | PK |
| `name` | string(100) | Wajib |
| `username` | string(50) | **Unik**, dipakai login |
| `email` | string(150) | Nullable, unik jika diisi; tidak untuk login |
| `password` | string | Hash Laravel |
| `role` | enum(`owner`,`admin`,`pic`) | Wajib |
| `branch_id` | FK → `branches.id` | Nullable. `owner`: `NULL`. `admin`: `NULL` = semua cabang. `pic`: **wajib** |
| `permissions` | json | Nullable; khusus `admin`: `manage_items`, `manage_stock`, `record_transactions`, `view_reports`, `export_reports` |
| `is_active` | boolean | Default `true` |
| `must_change_password` | boolean | Default `true` |
| `failed_login_attempts` | unsigned smallint | Default 0 |
| `locked_until` | datetime | Nullable; 15 menit setelah 5 kali gagal |
| `last_login_at` | timestamp | Nullable |
| `created_by` | FK → `users.id` | Nullable |
| `remember_token` | string(100) | Nullable |
| `created_at`, `updated_at` | timestamp | |

**Indeks:** unik `username`; `(role, is_active)`, `branch_id`.
**Aturan:** tidak dihapus permanen; `pic` wajib `branch_id`; `owner` tanpa `branch_id`; `export_reports` hanya sah bila `view_reports` ada; paksa logout = `DELETE FROM sessions WHERE user_id = ?`.

### 3.3 `categories`

`id`, `name` string(50) **unik** (`Bahan`, `Plastik`), timestamps. Diisi seeder idempoten, tanpa menu ubah.

### 3.4 `units`

`id`, `name` string(30) unik, `abbreviation` string(10) unik (kg, g, L, pcs, bks), timestamps.

### 3.5 `items` (katalog global)

| Kolom | Tipe | Aturan |
|---|---|---|
| `category_id` | FK → `categories.id` | Wajib, `restrictOnDelete` |
| `unit_id` | FK → `units.id` | Wajib, `restrictOnDelete` |
| `name` | string(150) | **Unik** |
| `allow_decimal` | boolean | Default `false` |
| `is_active` | boolean | Default `true` (global) |
| `created_by`, `updated_by` | FK → `users.id` | Nullable |
| `created_at`, `updated_at` | timestamp | |

Indeks: unik `name`; `category_id`, `is_active`. Tidak dihapus permanen; satuan terkunci setelah ada pergerakan.

### 3.6 `stock_balances`

| Kolom | Tipe | Aturan |
|---|---|---|
| `branch_id` | FK → `branches.id` | Wajib |
| `item_id` | FK → `items.id` | Wajib |
| `quantity` | decimal(15,3) | Saldo terkini; tidak boleh negatif |
| `min_stock` | decimal(15,3) | Stok minimum cabang; default 0 |
| `is_active` | boolean | Aktif di cabang; default `true` |
| `updated_at` | timestamp | |

**Indeks:** **unik `(branch_id, item_id)`**; `item_id`.
**Aturan:** dibuat saat barang diaktifkan di cabang bersamaan dengan `opening_stocks` dan baris pertama `daily_stock_summaries`. Dikunci `lockForUpdate()`. `quantity` harus sama dengan jumlah `quantity_change` pada ledger.

### 3.7 `opening_stocks` (stok awal inisiasi)

| Kolom | Tipe | Aturan |
|---|---|---|
| `branch_id` | FK → `branches.id` | Wajib |
| `item_id` | FK → `items.id` | Wajib |
| `quantity` | decimal(15,3) | ≥ 0 |
| **`source`** | enum(`manual`,`default`) | `manual` bila Owner/Admin mengisi; **`default`** bila sistem memakai nilai bawaan (**100**, dari konfigurasi `DEFAULT_OPENING_STOCK`) |
| `recorded_by` | FK → `users.id` | **Nullable** (kosong bila `default` dibuat sistem; pemicunya tetap tercatat di `activity_logs`) |
| `recorded_at` | timestamp | Waktu server |
| `created_at`, `updated_at` | timestamp | |

**Indeks:** **unik `(branch_id, item_id)`**.
**Aturan:** satu kali per barang per cabang; menghasilkan satu `stock_movements` bertipe `opening`. Baris `source = default` tampil dengan label "stok awal bawaan, belum dikonfirmasi" sampai stok awal hari diset manual atau ada penyesuaian (aplikasi menurunkan statusnya dari data ini dan `daily_stock_summaries`).

### 3.8 `stock_transactions`

| Kolom | Tipe | Aturan |
|---|---|---|
| `branch_id` | FK → `branches.id` | Wajib |
| `transaction_no` | string(40) | **Unik**, contoh `TRX-PST-IN-20261209-0001` |
| `type` | enum(`in`,`out`) | |
| `transacted_at` | datetime | **Waktu transaksi**; tanggalnya **harus hari berjalan (WIB)**, tidak boleh lampau/depan |
| `recorded_at` | datetime | **Waktu pencatatan**; diisi server |
| `recorded_by` | FK → `users.id` | **PIC penginput**, otomatis dari akun login |
| `counterparty_name` | string(100) | **Penanggung jawab barang**: pengantar (`in`) / pengambil (`out`), wajib |
| `receiver_name` | string(100) | Penerima, wajib |
| `notes` | text | Wajib untuk `out` (validasi aplikasi) |
| `status` | enum(`posted`,`void`) | Default `posted` |
| `voided_by` | FK → `users.id` | Nullable |
| `voided_at` | datetime | Nullable |
| `void_reason` | text | Nullable; wajib saat dibatalkan |
| `created_at`, `updated_at` | timestamp | |

**Indeks:** unik `transaction_no`; `(branch_id, transacted_at)`, `(branch_id, type, status)`, `recorded_by`.
**Aturan:** tidak diedit/dihapus; hanya dibatalkan, dan **hanya jika tanggal `transacted_at` = hari ini (WIB)**.

### 3.9 `stock_transaction_items`

`id`, `stock_transaction_id` (FK, `restrictOnDelete`), `item_id` (FK, `restrictOnDelete`), `quantity` decimal(15,3) > 0, `unit_abbreviation` string(10) (salinan satuan), timestamps. Indeks: `stock_transaction_id`, `item_id`. Stok sebelum/sesudah diambil dari `stock_movements`.

### 3.10 `stock_movements` (ledger)

| Kolom | Tipe | Aturan |
|---|---|---|
| `branch_id` | FK → `branches.id` | Wajib |
| `item_id` | FK → `items.id` | Wajib |
| `movement_type` | enum(`opening`,`in`,`out`,`adjustment`,`opening_correction`,`void_reversal`) | |
| `quantity_change` | decimal(15,3) | Bertanda |
| `balance_before` | decimal(15,3) | |
| `balance_after` | decimal(15,3) | Tidak boleh negatif |
| `occurred_at` | datetime | Waktu efektif |
| `stock_transaction_item_id` | FK nullable | Untuk `in`, `out`, `void_reversal` |
| `stock_adjustment_id` | FK nullable | Untuk `adjustment` dan `opening_correction` |
| `opening_stock_id` | FK nullable | Untuk `opening` |
| `created_by` | FK → `users.id` nullable | Nullable untuk `opening` bawaan sistem |
| `created_at` | timestamp | **Tanpa `updated_at`** |

**Indeks:** `(branch_id, item_id, occurred_at)`, `(branch_id, item_id, id)`, `movement_type`.
**Aturan:** **append-only**. Setiap baris memiliki tepat satu sumber. Karena transaksi hanya pada hari berjalan, urutan `id` selaras dengan urutan waktu hari itu.

### 3.11 `stock_adjustments`

| Kolom | Tipe | Aturan |
|---|---|---|
| `branch_id` | FK → `branches.id` | Wajib |
| `item_id` | FK → `items.id` | Wajib |
| **`kind`** | enum(`adjustment`,`opening_correction`) | `adjustment` = penyesuaian stok; `opening_correction` = set stok awal hari |
| `system_quantity` | decimal(15,3) | Stok sistem (atau stok awal hari sebelum diset) |
| `counted_quantity` | decimal(15,3) | Hasil hitung fisik / stok awal hari yang baru, ≥ 0 |
| `difference` | decimal(15,3) | `counted_quantity − system_quantity` |
| `reason` | text | **Wajib** |
| `adjusted_by` | FK → `users.id` | Owner atau Admin berizin |
| `adjusted_at` | datetime | Waktu server |
| `created_at`, `updated_at` | timestamp | |

**Indeks:** `(branch_id, item_id)`, `adjusted_at`, `kind`.
**Aturan:** tidak diedit/dihapus. `opening_correction` hanya sah untuk hari berjalan dan hanya bila barang **belum memiliki pergerakan lain hari itu** (selain baris stok awal hari).

### 3.12 `daily_stock_summaries` (ringkasan harian)

| Kolom | Tipe | Aturan |
|---|---|---|
| `id` | bigint unsigned | PK |
| `branch_id` | FK → `branches.id` | Wajib |
| `item_id` | FK → `items.id` | Wajib |
| `summary_date` | date | Tanggal WIB |
| `opening_qty` | decimal(15,3) | **Stok awal hari** |
| `opening_source` | enum(`default`,`initial`,`carried`,`manual`) | `default` = bawaan 100; `initial` = diisi manual saat inisiasi; `carried` = otomatis dari stok akhir hari sebelumnya; `manual` = diset untuk koreksi |
| `opening_set_by` | FK → `users.id` | Nullable; pelaku bila `manual`/`initial` |
| `opening_set_reason` | text | Nullable; wajib bila `manual` |
| `opening_set_at` | datetime | Nullable |
| `total_in` | decimal(15,3) | Total penambahan (transaksi valid) |
| `count_in` | unsigned int | **Berapa kali** penambahan |
| `total_out` | decimal(15,3) | Total pengurangan |
| `count_out` | unsigned int | **Berapa kali** pengurangan |
| `total_adjustment` | decimal(15,3) | Penyesuaian bersih (bertanda) |
| `count_adjustment` | unsigned int | Berapa kali penyesuaian |
| `closing_qty` | decimal(15,3) | **Stok akhir hari** (diperbarui sepanjang hari) |
| `created_at`, `updated_at` | timestamp | |

**Indeks:** **unik `(branch_id, item_id, summary_date)`**; `(branch_id, summary_date)`.
**Rumus (harus selalu benar):** `closing_qty = opening_qty + total_in − total_out + total_adjustment`.
**Aturan:**
- Baris hari ini diperbarui **dalam transaksi database yang sama** dengan ledger dan saldo (dikunci bersama `stock_balances`).
- Baris dengan `summary_date` < hari ini (WIB) **hanya-baca** (hari ditutup); aplikasi menolak setiap perubahan.
- **Pembuatan lazy tanpa cron:** saat data hari berjalan diakses atau transaksi pertama dicatat, layanan `ensureSummaries(branch, item)` membuat baris untuk setiap tanggal yang terlewat sejak baris terakhir: `opening_qty` = `closing_qty` baris sebelumnya, `opening_source = carried`, semua total dan jumlah 0, `closing_qty = opening_qty`.
- Baris pertama (hari inisiasi): `opening_qty` dari `opening_stocks`; `opening_source` = `initial` bila `opening_stocks.source = manual`, atau `default` bila bawaan.
- Pembatalan transaksi hari berjalan **mengurangi** `total_in/out` dan `count_in/out` pada baris hari itu.
- `opening_correction`: `opening_qty` diganti nilai baru, `opening_source = manual`, `opening_set_by/reason/at` diisi, `closing_qty` disesuaikan; syarat: tidak ada pergerakan lain barang itu pada hari itu.

### 3.13 `transaction_sequences`

`id`, `branch_id`, `type` enum(`in`,`out`), `sequence_date` date, `last_number` unsigned int, timestamps. **Unik `(branch_id, type, sequence_date)`**; baris dikunci saat membuat nomor. Format: `TRX-{branches.code}-{IN|OUT}-{YYYYMMDD}-{0001}`.

### 3.14 `activity_logs`

| Kolom | Tipe | Aturan |
|---|---|---|
| `user_id` | FK → `users.id` | Nullable |
| `branch_id` | FK → `branches.id` | Nullable |
| `action` | string(50) | `login`, `login_failed`, `logout`, `account.locked`, `account.unlocked`, `account.force_logout`, `user.create`, `user.reset_password`, `user.permissions`, `transaction.create`, `transaction.void`, `stock.adjust`, `stock.opening_initial`, `stock.opening_default`, `stock.opening_correction`, `item.update`, `branch.update` |
| `subject_type`, `subject_id` | string(50), unsigned bigint | Nullable |
| `description` | string(255) | Ringkasan bahasa Indonesia |
| `properties` | json | Nullable; nilai lama/baru **tanpa password** |
| `ip_address` | string(45) | |
| `created_at` | timestamp | **Tanpa `updated_at`** |

Indeks: `user_id`, `action`, `created_at`, `(subject_type, subject_id)`, `branch_id`. Append-only. Owner melihat semua; Admin hanya `login*`, `account.*`, `user.*` untuk PIC dalam cakupannya.

---

## 4. Ringkasan Relasi

| Dari | Ke | Jenis |
|---|---|---|
| `branches` | `users` | 1 – N (nullable) |
| `branches` | tabel operasional (`stock_balances`, `opening_stocks`, `stock_transactions`, `stock_movements`, `stock_adjustments`, `daily_stock_summaries`, `transaction_sequences`) | 1 – N |
| `categories` / `units` | `items` | 1 – N |
| `items` | `stock_balances`, `daily_stock_summaries` | 1 – N (per cabang / per hari) |
| `stock_transactions` | `stock_transaction_items` | 1 – N |
| `stock_transaction_items` | `stock_movements` | 1 – 1..2 (dua bila dibatalkan) |
| `stock_adjustments` / `opening_stocks` | `stock_movements` | 1 – 1 |
| `users` | `stock_transactions` | 1 – N (PIC penginput) |

---

## 5. Aturan Cakupan Cabang

| Peran | Filter data |
|---|---|
| Owner | Tanpa filter; dapat memilih satu cabang atau semua |
| Admin | `branch_id = users.branch_id`; bila `NULL`, tanpa filter |
| PIC | `branch_id = users.branch_id` (selalu) |

Terapkan lewat global scope/policy pada `StockBalance`, `StockTransaction`, `StockMovement`, `StockAdjustment`, `OpeningStock`, `DailyStockSummary`, `ActivityLog`. Jangan mempercayai `branch_id` dari form.

---

## 6. Alur Data (untuk implementasi service)

**Prasyarat setiap penulisan stok hari berjalan** (dalam satu `DB::transaction()`):

1. Kunci `stock_balances` `(branch_id, item_id)` dengan `lockForUpdate`, **berurutan menurut `item_id`**.
2. Jalankan `ensureSummaries` sehingga baris `daily_stock_summaries` hari ini ada (stok awal otomatis dari kemarin).

**Barang keluar (`out`):**

3. Validasi: barang aktif di cabang, aturan desimal, `transacted_at` pada hari ini (WIB), `quantity ≥ jumlah`.
4. Buat `transaction_no` (kunci `transaction_sequences`).
5. Simpan `stock_transactions` (`recorded_by` = akun login) dan `stock_transaction_items`.
6. Buat `stock_movements` (`quantity_change` negatif, saldo sebelum/sesudah).
7. Perbarui `stock_balances.quantity`.
8. Perbarui baris hari ini: `total_out += jumlah`, `count_out += 1`, `closing_qty -= jumlah`.
9. Catat `activity_logs`.

**Barang masuk:** sama, `total_in`/`count_in`, tanpa pemeriksaan stok.
**Pembatalan (hari berjalan):** `status = void`; `stock_movements` `void_reversal`; saldo dikembalikan; baris hari itu `total_*` dan `count_*` dikurangi, `closing_qty` disesuaikan; tolak bila saldo menjadi minus atau transaksi bukan hari ini.
**Penyesuaian:** `stock_adjustments` (`kind = adjustment`); `stock_movements` `adjustment`; baris hari ini `total_adjustment += selisih`, `count_adjustment += 1`, `closing_qty += selisih`.
**Set stok awal hari:** syarat tidak ada pergerakan lain hari ini; `stock_adjustments` (`kind = opening_correction`); `stock_movements` `opening_correction`; baris hari ini `opening_qty += selisih`, `closing_qty += selisih`, `opening_source = manual`.
**Aktivasi barang di cabang:** buat `stock_balances`, `opening_stocks` (`source = manual` bila diisi, atau `default` = nilai `DEFAULT_OPENING_STOCK`), ledger `opening`, dan baris `daily_stock_summaries` hari ini.

---

## 7. Query Penting

> Contoh memakai sintaks MySQL/TiDB. Untuk PostgreSQL ganti `INTERVAL 1 DAY` dengan `INTERVAL '1 day'` dan sesuaikan `DATE()`. Disarankan menulis query lewat Eloquent/Query Builder agar tidak bergantung dialek.

### 7.1 Rekonsiliasi saldo vs ledger (hasil harus kosong)

```sql
SELECT b.branch_id, b.item_id, b.quantity AS saldo_cache,
       COALESCE(SUM(m.quantity_change), 0) AS saldo_ledger
FROM stock_balances b
LEFT JOIN stock_movements m
       ON m.branch_id = b.branch_id AND m.item_id = b.item_id
GROUP BY b.branch_id, b.item_id, b.quantity
HAVING b.quantity <> COALESCE(SUM(m.quantity_change), 0);
```

### 7.2 Rekonsiliasi rumus ringkasan harian (hasil harus kosong)

```sql
SELECT id, branch_id, item_id, summary_date
FROM daily_stock_summaries
WHERE closing_qty <> opening_qty + total_in - total_out + total_adjustment;
```

### 7.3 Kesinambungan stok awal otomatis (hasil harus kosong)

```sql
SELECT d.branch_id, d.item_id, d.summary_date
FROM daily_stock_summaries d
JOIN daily_stock_summaries p
  ON p.branch_id = d.branch_id AND p.item_id = d.item_id
 AND p.summary_date = d.summary_date - INTERVAL 1 DAY
WHERE d.opening_source = 'carried' AND d.opening_qty <> p.closing_qty;
```

### 7.4 Laporan Harian Stok: ringkasan (satu hari, satu cabang)

```sql
SELECT d.summary_date  AS tanggal,
       c.name          AS kategori,
       i.name          AS barang,
       u.abbreviation  AS satuan,
       d.opening_qty   AS stok_awal,
       d.opening_source AS sumber_stok_awal,
       d.total_in, d.count_in,
       d.total_out, d.count_out,
       d.total_adjustment, d.count_adjustment,
       d.closing_qty   AS stok_akhir,
       CASE WHEN d.summary_date < :hari_ini THEN 'Ditutup' ELSE 'Berjalan' END AS status_hari
FROM daily_stock_summaries d
JOIN items i      ON i.id = d.item_id
JOIN categories c ON c.id = i.category_id
JOIN units u      ON u.id = i.unit_id
WHERE d.branch_id = :branch_id AND d.summary_date = :tanggal
ORDER BY c.name, i.name;
```

### 7.5 Laporan Harian Stok: rincian transaksi per barang

Menampilkan stok sebelum/sesudah, penanggung jawab barang, dan PIC penginput. Transaksi dibatalkan tetap tampil dengan statusnya.

```sql
SELECT t.transaction_no, t.transacted_at AS waktu_transaksi, t.recorded_at AS waktu_pencatatan,
       t.type AS jenis, ti.quantity AS jumlah, ti.unit_abbreviation AS satuan,
       m.balance_before AS stok_sebelum, m.balance_after AS stok_sesudah,
       t.counterparty_name AS pengantar_pengambil, t.receiver_name AS penerima,
       pic.name AS pic_penginput, t.notes AS keterangan, t.status
FROM stock_transactions t
JOIN stock_transaction_items ti ON ti.stock_transaction_id = t.id
JOIN users pic ON pic.id = t.recorded_by
LEFT JOIN stock_movements m
       ON m.stock_transaction_item_id = ti.id AND m.movement_type IN ('in','out')
WHERE t.branch_id = :branch_id AND ti.item_id = :item_id
  AND t.transacted_at >= :tanggal AND t.transacted_at < :tanggal + INTERVAL 1 DAY
ORDER BY t.transacted_at, t.id;
```

Penyesuaian dan koreksi stok awal hari ditampilkan dari `stock_adjustments` (pelaksana = `adjusted_by`, alasan = `reason`) pada tanggal yang sama.

### 7.6 Stok akhir per barang lintas cabang (Owner)

```sql
SELECT i.name AS barang, u.abbreviation AS satuan, br.name AS cabang, b.quantity AS stok
FROM stock_balances b
JOIN items i     ON i.id = b.item_id
JOIN units u     ON u.id = i.unit_id
JOIN branches br ON br.id = b.branch_id
WHERE b.is_active = 1
ORDER BY i.name, br.name;
```

### 7.7 Barang dengan stok awal bawaan belum dikonfirmasi

```sql
SELECT o.branch_id, o.item_id
FROM opening_stocks o
WHERE o.source = 'default'
  AND NOT EXISTS (
        SELECT 1 FROM stock_adjustments a
        WHERE a.branch_id = o.branch_id AND a.item_id = o.item_id
          AND a.kind = 'opening_correction');
```

---

## 8. Catatan Dialek dan Penerapan di Vercel

- **Pilihan database produksi:** TiDB Cloud Starter (MySQL-kompatibel; tersedia lewat Vercel Marketplace dengan tingkat gratis) atau PostgreSQL (Neon, Supabase, dll.). Rancangan ini ditulis MySQL-kompatibel; untuk PostgreSQL, enum Laravel dijadikan kolom string dengan constraint dan query di bagian 7 disesuaikan.
- **Penguncian baris** (`lockForUpdate`) dan transaksi harus diuji pada database produksi pilihan, karena perilakunya bisa berbeda dari MySQL lokal.
- **Koneksi:** container serverless membuka koneksi per instance; jaga jumlah koneksi kecil dan gunakan region database yang dekat dengan region fungsi.
- **Migration:** dijalankan sebagai langkah rilis terpisah (`php artisan migrate --force` dari CI atau komputer pengembang), bukan saat container mulai.
- **Sesi dan cache** memakai tabel `sessions` dan `cache` di database yang sama.

---

## 9. Data Awal (Seeder dan Konfigurasi)

| Item | Isi | Catatan |
|---|---|---|
| `BranchSeeder` | Cabang `PST` "Baso Solo Swalayan (Pusat)" | Idempoten |
| `CategorySeeder` | `Bahan`, `Plastik` | Idempoten |
| `UnitSeeder` | kg, g, L, pcs, bks | Idempoten |
| Owner pertama | 1 akun `owner` | Perintah artisan/seeder dari `.env` lokal, dijalankan ke database produksi oleh pengembang; `must_change_password = true`; tanpa password tetap di kode |
| `DEFAULT_OPENING_STOCK` | `100` | Konfigurasi environment; dipakai hanya saat stok awal inisiasi tidak diisi |
| `DemoSeeder` (opsional) | Barang, akun Admin/PIC, dan cabang kedua berlabel DEMO | Hanya di `local`, password acak |
