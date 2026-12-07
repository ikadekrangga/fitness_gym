# Logika Bisnis End-to-End — NR Gym

Pendamping [`PRD.md`](PRD.md). Dokumen ini menjelaskan **bagaimana** sistem bekerja: model data, invarian, alur per fitur, state machine, konkurensi, dan pesan error. Setiap aturan merujuk ke kelas yang menerapkannya supaya bisa langsung dicari di kode.

> Aturan emas: logika bisnis hanya ada di `app/Services/*` (dan `app/Actions/*`). Controller hanya validasi (FormRequest) → panggil service → bungkus `ApiResponse`. Pelanggaran aturan bisnis dilempar sebagai `BusinessRuleException` (HTTP 422).

---

## 1. Arsitektur request

```mermaid
flowchart LR
    S([START]) --> V[Vue page Inertia]
    V -->|useApi fetch /api/*| MW[Middleware auth:sanctum + role:...]
    MW --> FR[FormRequest validasi]
    FR --> C[Controller]
    C --> SV[Service: DB::transaction + lockForUpdate]
    SV --> M[(PostgreSQL)]
    SV --> RS[API Resource]
    RS --> AR[ApiResponse envelope]
    AR --> E([END])
```

- Halaman web (`routes/web.php`) hanya merender komponen Inertia. Data diambil dari `/api/*` dengan sesi cookie Sanctum.
- Envelope respons: `{ success, message, data, errors?, meta? }` (`app/Helpers/ApiResponse.php`).
- Penanganan exception terpusat di `bootstrap/app.php`: `ValidationException` → 422 + `errors`, `BusinessRuleException` → 422, `AuthenticationException` → 401, `AuthorizationException`/role → 403, `ModelNotFound` → 404, `ThrottleRequests` → 429, lainnya → 500 dengan pesan generik (detail hanya di log).

## 2. Model data

```mermaid
erDiagram
    users ||--o| customers : "user_id (portal)"
    users ||--o{ payments : "user_id kasir / cancelled_by"
    users ||--o{ visits : "user_id pencatat"
    product_categories ||--o{ products : category_id
    customers ||--o{ memberships : ""
    customers ||--o{ payments : ""
    customers ||--o{ visits : ""
    customers ||--o{ voucher_claims : ""
    products ||--o{ memberships : "paket"
    products ||--o{ payment_items : ""
    products ||--o{ vouchers : "produk promo"
    payments ||--o{ payment_items : ""
    payments ||--o{ memberships : "periode yang dibeli"
    memberships ||--o{ visits : ""
    vouchers ||--o{ voucher_claims : ""
    voucher_claims ||--o| payment_items : voucher_claim_id
```

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `users` | `role` (admin/staff/customer), `is_active`, `phone` | `role` & `is_active` tidak mass-assignable |
| `customers` | `user_id` (nullable), `phone` unik, `email` unik, `deleted_at` | Pelanggan walk-in tidak punya `user_id` |
| `products` | `type`, `price`, `stock` (null = tidak dilacak), `duration` (hari, wajib untuk Membership), `is_active`, `deleted_at` | |
| `memberships` | `start_date`, `end_date`, `status`, `payment_id`, `duration` | Satu baris = satu periode berbayar |
| `payments` | `invoice_number` unik, `method`, `subtotal_amount`, `discount_amount`, `total_amount`, `status`, `paid_at`, `user_id`, `cancelled_*` | |
| `payment_items` | `quantity`, `price` (snapshot), `discount_amount`, `subtotal`, `voucher_claim_id` | Harga disalin saat transaksi, tidak ikut berubah |
| `visits` | `check_in_time`, `check_out_time`, `membership_id`, `user_id` | |
| `vouchers` | `code` unik, `product_id`, `discount_type`, `discount_value`, `quota`, `claimed_count`, `claim_start_at`, `claim_end_at`, `valid_days`, `valid_until` | |
| `voucher_claims` | `status`, `claimed_at`, `expires_at`, `used_at`, `payment_id` | `UNIQUE(voucher_id, customer_id)` |
| `invoice_sequences` | `date` (PK, `Ymd`), `last_number` | Counter faktur harian |

Foreign key memakai `RESTRICT`, jadi data yang sudah dipakai transaksi tidak bisa dihapus permanen. Master data (customers, products, categories, vouchers) dihapus dengan **soft delete**.

### Enum (`app/Enums`)
| Enum | Nilai |
|---|---|
| `UserRole` | `admin`, `staff`, `customer` (`backOffice()` = admin+staff) |
| `ProductType` | `Membership`, `Insidentil`, `Suplemen`, `Drink` |
| `PaymentMethod` | `cash`, `transfer`, `qris` |
| `PaymentStatus` | `paid`, `cancelled`, `pending` (belum dipakai) |
| `MembershipStatus` | `active`, `inactive`, `cancelled` |
| `CheckInAction` | `visit`, `register_membership`, `renew_membership` |
| `DiscountType` | `percent`, `fixed` |
| `VoucherClaimStatus` | `claimed`, `used`, `expired` |

## 3. Invarian (tidak boleh dilanggar)

1. **Stok tidak pernah negatif.** `stok tersedia = stock − klaim voucher aktif untuk produk itu`. Penjualan ditolak jika `quantity > stok tersedia` (ditambah 1 jika pembeli memakai klaimnya sendiri untuk produk itu).
2. **Nomor faktur unik**, format `INV-YYYYMMDD-NNNN`, reset tiap hari (WIB).
3. **`total_amount = subtotal_amount − discount_amount`**. Diskon voucher hanya untuk 1 unit dan tidak melebihi harga unit.
4. **Membership aktif** = `status = active` **dan** `start_date ≤ now < end_date`. Kolom `status` saja tidak cukup.
5. **Periode membership tidak tumpang tindih.** Periode baru dimulai pada `max(end_date)` periode aktif, atau `now` jika tidak ada.
6. **Satu kunjungan terbuka per pelanggan per hari** (belum check-out).
7. **Kuota voucher**: `claimed_count ≤ quota`. Satu pelanggan maksimal satu klaim per voucher.
8. **Paket membership hanya dijual lewat Presensi**, 1 unit per transaksi.
9. **Minimal satu admin aktif.** Pengguna tidak bisa menonaktifkan atau menurunkan peran dirinya sendiri.
10. **Riwayat tidak hilang.** Transaksi tidak dihapus, hanya dibatalkan. Master data di-soft delete.

## 4. Autentikasi & otorisasi

| Alur | Implementasi | Aturan |
|---|---|---|
| Login web | Fortify `authenticateUsing` | Gagal jika `is_active = false`. Rate limit 5/menit per email+IP |
| Redirect setelah login | `HomeRedirectResponse` | customer → `/portal`, lainnya → `/dashboard` |
| Daftar (web & `POST /api/register`) | `CreateNewUser` / `RegisterCustomer` | Satu transaksi: buat `users` (role customer) + `customers` (user_id tertaut). Email unik di kedua tabel, HP unik di `customers` |
| Login API | `AuthController::login` | Mengembalikan token Sanctum (kedaluwarsa 7 hari). Akun nonaktif → 403 |
| Otorisasi | Middleware `role:admin,staff` (`EnsureUserHasRole`) | Diterapkan di route web **dan** API. Customer ke back office → 403 |

Matriks hak akses ringkas:

| Aksi | admin | staff | customer |
|---|:-:|:-:|:-:|
| Lihat dasbor (tanpa pendapatan) | ✓ | ✓ | |
| Lihat angka pendapatan | ✓ | | |
| Lihat/tambah pelanggan, presensi, kasir, riwayat | ✓ | ✓ | |
| Edit/hapus pelanggan | ✓ | | |
| CRUD produk, kategori, voucher | ✓ | | |
| Batalkan transaksi / membership | ✓ | | |
| Kelola akun admin/staf | ✓ | | |
| Portal member, klaim voucher | | | ✓ |

## 5. Alur check-in (Presensi)

Kelas: `CheckInService::checkIn()`. Semua langkah dalam **satu** `DB::transaction`. Baris `customers` dikunci (`lockForUpdate`) agar double-click atau dua meja tidak membuat data ganda.

```mermaid
flowchart TD
    S([START]) --> L[Kunci baris pelanggan]
    L --> A{Aksi?}
    A -->|visit| V1{Membership aktif?}
    V1 -->|tidak| X1[422: tidak memiliki membership aktif]
    V1 -->|ya| V2{Sudah check-in hari ini & belum check-out?}
    V2 -->|ya| X2[422: sudah check-in hari ini]
    V2 -->|tidak| REC[Catat visit]
    A -->|register_membership| R1{Membership aktif?}
    R1 -->|ya| X3[422: gunakan perpanjang]
    R1 -->|tidak| BUY
    A -->|renew_membership| BUY[Produk harus tipe Membership]
    BUY --> PAY[PaymentService::checkout allowMembership=true + voucher opsional]
    PAY --> PER[MembershipService::createPeriod]
    PER --> OPEN{Ada visit terbuka hari ini?}
    OPEN -->|ya| KEEP[Pakai visit yang ada]
    OPEN -->|tidak| REC
    REC --> E([END: visit, membership, payment])
    KEEP --> E
    X1 --> E2([END: rollback])
    X2 --> E2
    X3 --> E2
```

Detail aturan:
- `register_membership` saat masih aktif ditolak. Staf harus memilih `renew_membership`.
- `renew_membership` boleh saat aktif maupun tidak aktif. Periode baru dimulai di akhir cakupan (`coveredUntil`), sehingga sisa hari tidak hilang.
- `product_id` dan `payment_method` wajib untuk register/renew (`CheckInRequest`).
- Membeli perpanjangan saat pelanggan sudah di dalam gym tidak membuat visit kedua.

Contoh perhitungan periode. Pelanggan aktif sampai 10 Des, lalu membeli Paket Bulanan (30 hari) pada 7 Des:

```
start_date = coveredUntil = 10 Des
end_date   = 10 Des + 30 hari = 9 Jan
```

Pembatalan payment perpanjangan hanya membatalkan periode 10 Des–9 Jan. Periode berjalan tetap utuh.

**Check-out** (`VisitService::checkOut`): mengisi `check_out_time = now`. Ditolak jika sudah check-out.

## 6. Alur penjualan kasir (checkout)

Kelas: `PaymentService::checkout()`. Dipakai oleh Kasir (`POST /api/payments`) dan Presensi.

```mermaid
flowchart TD
    S([START]) --> T[Mulai transaksi]
    T --> LK[Kunci produk urut id]
    LK --> LOOP[Untuk setiap item]
    LOOP --> AC{Produk ada & aktif?}
    AC -->|tidak| X[422 + rollback]
    AC -->|ya| MB{Tipe Membership?}
    MB -->|ya, bukan dari presensi| X
    MB -->|ya, qty ≠ 1| X
    MB -->|tidak / valid| VC{Ada voucher_code?}
    VC -->|ya| CL[Kunci klaim milik pelanggan: harus claimed, belum kedaluwarsa, produk cocok, tidak dipakai 2x]
    VC -->|tidak| ST
    CL --> ST{Produk melacak stok?}
    ST -->|ya| CK{qty ≤ tersedia + booking sendiri?}
    CK -->|tidak| X
    CK -->|ya| LN[Hitung baris]
    ST -->|tidak| LN
    LN --> LOOP
    LOOP -->|selesai| INV[Ambil nomor faktur]
    INV --> P[Simpan payment status paid]
    P --> IT[Simpan items, kurangi stok, tandai klaim used]
    IT --> E([END: commit])
    X --> E2([END])
```

Perhitungan per baris dan per transaksi:

```
diskon_baris   = voucher ? min(harga × persen/100 atau nominal, harga) : 0
subtotal_baris = harga × qty − diskon_baris
subtotal       = Σ harga × qty
diskon         = Σ diskon_baris
total          = subtotal − diskon
```

Contoh: Whey Protein 1kg Rp350.000 × 2 dengan voucher `WHEY20`.

```
diskon_baris   = 20% × 350.000 = 70.000   (hanya 1 unit)
subtotal_baris = 350.000 × 2 − 70.000 = 630.000
```

Aturan tambahan:
- Lock produk diurutkan berdasarkan `id` untuk mencegah deadlock antar kasir.
- `items.*.product_id` harus `distinct` dalam satu transaksi (`StorePaymentRequest`), maksimal 50 item.
- Satu klaim voucher hanya untuk satu baris.

### Pembatalan transaksi (admin)
Kelas: `PaymentService::cancel()`. Hanya untuk status `paid`.
1. Kunci payment.
2. Kembalikan stok setiap item yang melacak stok (termasuk produk yang sudah diarsipkan).
3. Ubah status membership yang dibeli payment ini menjadi `cancelled`.
4. Klaim voucher yang dipakai: kembali ke `claimed` jika `expires_at` masih di masa depan, selain itu `expired`. `used_at` dan `payment_id` dikosongkan.
5. Set `status = cancelled`, `cancelled_at`, `cancelled_by`, `cancel_reason`.

## 7. Penomoran faktur

Kelas: `InvoiceNumberGenerator::next()`. **Wajib** dipanggil di dalam transaksi (kalau tidak, melempar `LogicException`).

```mermaid
flowchart LR
    S([START]) --> I[insertOrIgnore baris tanggal hari ini]
    I --> L[SELECT last_number FOR UPDATE]
    L --> N[last_number + 1, simpan]
    N --> F[INV-YYYYMMDD-NNNN]
    F --> E([END])
```

Baris tanggal dikunci sampai transaksi commit, jadi kasir kedua menunggu dan mendapat nomor berikutnya. Saat baris pertama dibuat, counter dimulai dari nomor faktur tertinggi yang sudah ada di hari itu (kompatibel dengan data lama).

## 8. Voucher berkuota

Kelas: `VoucherService`, model `Voucher`, `VoucherClaim`.

### State machine klaim

```mermaid
stateDiagram-v2
    [*] --> claimed : klaim berhasil
    claimed --> used : dipakai di checkout
    claimed --> expired : expires_at lewat (job per jam)
    used --> claimed : transaksi dibatalkan & belum kedaluwarsa
    used --> expired : transaksi dibatalkan & sudah kedaluwarsa
    expired --> [*]
```

### Alur klaim (`claim`)
Semua dalam satu transaksi:
1. Voucher harus **claimable**: `is_active` dan `claim_start_at ≤ now ≤ claim_end_at`. Jika tidak → "Voucher tidak sedang dalam periode klaim."
2. Pelanggan belum pernah klaim voucher ini. Jika sudah → "Anda sudah pernah mengklaim voucher ini."
3. Ambil kuota secara atomik:
   ```sql
   UPDATE vouchers SET claimed_count = claimed_count + 1
   WHERE id = ? AND claimed_count < quota
   ```
   0 baris terubah → "Kuota voucher sudah habis."
4. Jika voucher terikat produk berstok: kunci produk, lalu cek `stok tersedia ≥ 1`. Jika tidak → "Stok promo sudah habis…" (seluruh transaksi di-rollback, termasuk kuota).
5. Buat klaim dengan `expires_at = min(now + valid_days, valid_until)`.
6. Jika dua request klaim bersamaan lolos ke langkah ini, `UNIQUE(voucher_id, customer_id)` yang memutuskan, dan yang kalah mendapat pesan "sudah pernah mengklaim".

### Booking stok
Stok yang dibooking **tidak disimpan** sebagai counter, tapi dihitung:

```
reservedStock  = jumlah klaim berstatus claimed, expires_at > now, voucher.product_id = produk
availableStock = stock − reservedStock
```

Karena dihitung, klaim yang kedaluwarsa otomatis melepas booking walaupun job terjadwal belum berjalan.

### Status voucher di portal (`listForCustomer`)
Urutan pengecekan: `claimed` (sudah diklaim pelanggan ini) → `sold_out` (sisa kuota 0) → `out_of_stock` (produk berstok dan tersedia < 1) → `available`.

### Pemakaian (`lockRedeemableClaim`)
Klaim dicari berdasarkan kode (case-insensitive, termasuk voucher yang sudah dihapus) milik pelanggan tersebut. Klaim harus redeemable (`claimed` dan belum kedaluwarsa) dan produknya cocok jika voucher terikat produk.

### Aturan admin
- `quota` tidak boleh diturunkan di bawah `claimed_count`.
- Diskon `percent` maksimal 100. `claim_end_at > claim_start_at`, `valid_until ≥ claim_end_at`, `valid_days` 1–365.
- Hapus voucher = nonaktif + soft delete. Klaim lama dan riwayat transaksi tetap utuh.

## 9. Status pelanggan & dasbor

`CustomerService::query()`:

| Tab | Definisi |
|---|---|
| Aktif | Punya membership aktif saat ini (invarian 4) |
| Segera berakhir | Aktif, **dan** tidak ada periode aktif yang `end_date`-nya melewati `now + 7 hari` (perpanjangan antre membuat pelanggan tidak masuk tab ini) |
| Tidak aktif | Tidak punya membership aktif saat ini |

Dasbor (`DashboardService::summary`):
- `active_memberships`: periode yang berlaku sekarang.
- `expiring_memberships`: periode aktif dengan `end_date` dalam 7 hari.
- `low_stock_products`: produk aktif dengan `stock ≤ GYM_LOW_STOCK_THRESHOLD` (5).
- Pendapatan (khusus admin) hanya menjumlah payment berstatus `paid`. Grafik menampilkan 7 hari terakhir.

Riwayat transaksi (`PaymentService::summary`): `revenue` = Σ `total_amount` berstatus paid; `cancelled` = jumlah yang dibatalkan. Filter status diabaikan saat menghitung kartu ringkasan.

## 10. Produk, kategori, akun

- Mengubah `type` produk yang sudah dipakai membership ditolak.
- `duration` wajib jika `type = Membership`. Stok untuk Membership diabaikan (`tracksStock()` = false).
- Hapus kategori ditolak jika masih ada produk.
- Hapus produk = nonaktif + soft delete. Faktur lama tetap menampilkan nama produk.
- `UserService`: hanya mengelola admin/staf. `guardAgainstLockout` menerapkan invarian 9. Menonaktifkan akun mencabut semua token API-nya, dan akun itu tidak bisa login lagi.
- Portal `updateProfile` memperbarui `users` dan `customers` dalam satu transaksi.

## 11. Tugas terjadwal & notifikasi

Jadwal di `routes/console.php`, zona waktu Asia/Jakarta. Server perlu cron `* * * * * php artisan schedule:run`.

| Command | Jadwal | Efek |
|---|---|---|
| `gym:expire-memberships` | 00:05 | `active` dengan `end_date ≤ now` → `inactive` |
| `gym:expire-voucher-claims` | tiap jam | `claimed` dengan `expires_at ≤ now` → `expired` |
| `gym:send-alerts` | 07:00 | Notifikasi database (via queue) ke admin & staf aktif: `LowStockNotification`, `MembershipsExpiringNotification` |

Job ini hanya merapikan data. Aturan aktif/booking tetap benar meski job terlambat, karena dihitung dari tanggal.

### State machine membership

```mermaid
stateDiagram-v2
    [*] --> active : createPeriod (dibayar)
    active --> inactive : end_date lewat (job 00:05)
    active --> cancelled : admin batalkan membership / payment
    inactive --> [*]
    cancelled --> [*]
```

## 12. Katalog pesan error bisnis (422)

| Konteks | Pesan |
|---|---|
| Check-in | Pelanggan tidak memiliki membership aktif. Pilih daftar atau perpanjang membership. |
| Check-in | Pelanggan sudah check-in hari ini dan belum check-out. |
| Check-in | Pelanggan masih memiliki membership aktif. Gunakan perpanjang membership. |
| Check-in | Produk yang dipilih bukan paket membership. |
| Check-out | Pelanggan sudah check-out. |
| Checkout | Produk X tidak aktif. |
| Checkout | Paket membership dijual melalui menu Presensi (check-in). |
| Checkout | Paket membership hanya bisa dibeli 1 per transaksi. |
| Checkout | Stok X tidak cukup (tersedia N). |
| Checkout | Voucher K belum diklaim oleh pelanggan ini. / sudah dipakai atau kedaluwarsa. / hanya berlaku untuk X. / hanya bisa dipakai untuk satu produk. |
| Batal transaksi | Hanya transaksi berstatus lunas yang bisa dibatalkan. |
| Batal membership | Hanya membership aktif yang bisa dibatalkan. |
| Voucher | Voucher tidak sedang dalam periode klaim. / Anda sudah pernah mengklaim voucher ini. / Kuota voucher sudah habis. / Stok promo sudah habis. Coba lagi jika ada voucher yang kedaluwarsa. |
| Produk | Tipe produk tidak bisa diubah karena sudah dipakai membership. / Kategori masih memiliki produk… |
| Akun | Anda tidak bisa menonaktifkan atau menurunkan peran akun Anda sendiri. / Minimal harus ada satu admin aktif. |

## 13. Konfigurasi

| Env | Default | Fungsi |
|---|---|---|
| `APP_TIMEZONE` | `Asia/Jakarta` | Batas "hari ini", reset faktur, jadwal |
| `GYM_LOW_STOCK_THRESHOLD` | 5 | Ambang stok menipis |
| `GYM_MEMBERSHIP_EXPIRING_DAYS` | 7 | Jendela "segera berakhir" |
| `config/gym.php` `pagination` | 25 / maks 100 | Ukuran halaman |
| `SANCTUM_TOKEN_EXPIRATION` | 10080 menit (7 hari) | Umur token API |

## 14. Peta test

Setiap aturan di atas punya feature test. Saat mengubah aturan, ubah atau tambah test-nya terlebih dahulu.

| Area | File |
|---|---|
| Login, registrasi, token | `tests/Feature/Api/AuthTest.php` |
| Peran & akses | `tests/Feature/Api/AuthorizationTest.php` |
| Check-in, perpanjangan, visit | `tests/Feature/Api/CheckInTest.php` |
| Checkout, stok, faktur, pembatalan | `tests/Feature/Api/PaymentTest.php` |
| Voucher (kuota, unik, booking, kedaluwarsa) | `tests/Feature/Api/VoucherTest.php`, `PortalTest.php` |
| Pelanggan, produk, akun staf | `CustomerTest.php`, `ProductTest.php`, `UserManagementTest.php` |
| Dasbor, ringkasan, ekspor | `DashboardTest.php`, `ReportingTest.php` |
| Command terjadwal | `tests/Feature/Console/ScheduledCommandsTest.php` |
| Seeder demo | `tests/Feature/Seeders/DemoSeederTest.php` |
