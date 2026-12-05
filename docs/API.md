# NR Gym API

Base URL: `/api`. Web app (Inertia) memakai sesi cookie Sanctum. Klien lain memakai
header `Authorization: Bearer <token>` dari `POST /api/login`.

## Format respons

```json
{ "success": true, "message": "Daftar pelanggan.", "data": [ ... ], "meta": { "current_page": 1, "per_page": 25, "total": 248, "last_page": 10 } }
```

| Status | Arti | `errors` |
|---|---|---|
| 401 | Belum login / token tidak valid | – |
| 403 | Peran tidak diizinkan atau akun nonaktif | – |
| 404 | Data tidak ditemukan | – |
| 422 | Validasi gagal **atau** aturan bisnis dilanggar (stok habis, kuota habis, dsb.) | objek per field (validasi) |
| 429 | Terlalu banyak permintaan (login: 5/menit per email+IP; API: 120/menit) | – |

Daftar data dipaginasi: `?page=` dan `?per_page=` (bawaan 25, maksimal 100).

## Peran

`admin` · `staff` (back office) · `customer` (portal member). Registrasi publik selalu
membuat akun `customer`. Akun staf dan admin dibuat oleh admin lewat `/api/users`.

## Endpoint

### Publik
| Method | Path | Keterangan |
|---|---|---|
| POST | `/login` | `{ email, password, device_name? }` → token |
| POST | `/register` | Daftar member: `{ name, email, phone, password, password_confirmation }` |

### Semua pengguna yang login
| Method | Path | Keterangan |
|---|---|---|
| POST | `/logout` | Mencabut token aktif |
| GET | `/me` | Profil pengguna |

### Admin & staf
| Method | Path | Keterangan |
|---|---|---|
| GET | `/dashboard` | Ringkasan. Angka pendapatan hanya untuk admin |
| GET/POST | `/customers` | `?search=` nama/telepon/email |
| GET | `/customers/{id}` · `/customers/{id}/payments` · `/customers/{id}/visits` | |
| GET | `/products` | Filter `?type=Membership\|Insidentil\|Suplemen\|Drink&category_id=&is_active=&search=` |
| GET | `/products/{id}` · `/product-categories` · `/product-categories/{id}` | |
| POST | `/check-in` | Lihat di bawah |
| POST | `/visits/{id}/check-out` | |
| GET | `/visits/today` · `/visits/count/today` | |
| GET | `/memberships` | `?status=&customer_id=&expiring_within_days=` |
| GET | `/memberships/active?customer_id=` | Membership yang berlaku saat ini |
| GET | `/payments` (alias `/payments/history`) | `?period=today\|week\|month\|custom&date_from=&date_to=&search=&status=&payment_method=&customer_id=` |
| POST | `/payments` | Penjualan kasir (lihat di bawah) |
| GET | `/payments/{id}` · `/payments/revenue/today` | |
| GET | `/vouchers` · `/vouchers/{id}` · `/vouchers/{id}/claims` | |
| GET | `/notifications` | Notifikasi stok menipis & membership segera berakhir |
| POST | `/notifications/{id}/read` · `/notifications/read-all` | |

### Khusus admin
| Method | Path |
|---|---|
| PUT/DELETE | `/customers/{id}` (hapus = *soft delete*, riwayat tetap ada) |
| POST · PUT/DELETE | `/products` · `/products/{id}` (hapus = arsip) |
| POST · PUT/DELETE | `/product-categories` · `/product-categories/{id}` |
| POST | `/memberships/{id}/cancel` |
| POST | `/payments/{id}/cancel` `{ reason? }` (juga `/payments/cancel` dengan `payment_id`) |
| POST · PUT/DELETE | `/vouchers` · `/vouchers/{id}` |
| GET/POST · PUT/DELETE | `/users` · `/users/{id}` (hapus = nonaktifkan + cabut token) |

### Portal member (`customer`)
| Method | Path | Keterangan |
|---|---|---|
| GET/PUT | `/portal/profile` | |
| GET | `/portal/membership` | `current`, `covered_until`, `history` |
| GET | `/portal/visits` · `/portal/payments` | Hanya data milik sendiri |
| GET | `/portal/vouchers` | Tiap voucher memiliki `claim_state`: `available`, `claimed`, `sold_out`, `out_of_stock` |
| POST | `/portal/vouchers/{code}/claim` | Klaim voucher berkuota |
| GET | `/portal/voucher-claims` | "Voucher Saya" |

## Alur penting

### Check-in: `POST /check-in`
| `action` | Syarat | Yang terjadi (dalam satu transaksi) |
|---|---|---|
| `visit` | Membership aktif | Kunjungan dicatat. Ditolak jika masih ada kunjungan hari ini yang belum check-out |
| `register_membership` | Tidak ada membership aktif. Wajib `product_id` (Membership) dan `payment_method` | Pembayaran, membership baru, lalu kunjungan |
| `renew_membership` | Wajib `product_id` dan `payment_method` | Pembayaran, lalu periode baru yang dimulai saat periode berjalan berakhir (atau hari ini jika sudah habis), lalu kunjungan (jika belum ada) |

`voucher_code` opsional (misalnya `MEMBER10`). Respons: `{ visit, membership, payment|null }`.

### Kasir: `POST /payments`
```json
{ "customer_id": 1, "payment_method": "cash|transfer|qris",
  "items": [ { "product_id": 5, "quantity": 2 }, { "product_id": 7, "quantity": 1, "voucher_code": "WHEY20" } ] }
```
- Semua item diproses dalam satu transaksi. Jika satu item gagal (stok kurang, produk nonaktif,
  atau voucher tidak berlaku), tidak ada data yang tersimpan.
- Stok dikurangi secara atomik (baris produk dikunci). Nomor faktur `INV-YYYYMMDD-NNNN`
  diambil dari counter harian yang juga dikunci, sehingga tidak bisa ganda.
- Paket membership tidak dijual di kasir. Gunakan check-in.
- Pembatalan oleh admin mengembalikan stok, membatalkan periode membership yang dibayar,
  dan mengembalikan klaim voucher yang belum kedaluwarsa.

### Voucher berkuota
- Kuota diambil dengan `UPDATE … WHERE claimed_count < quota`, sehingga tidak pernah terjual melebihi kuota.
- Satu member hanya bisa mengklaim satu kali per voucher (`UNIQUE(voucher_id, customer_id)`).
- Voucher yang terikat produk berstok **membooking 1 unit** per klaim. Stok yang tersedia untuk
  pembeli lain = `stock` − klaim aktif yang belum kedaluwarsa (dihitung langsung, bukan counter).
- Klaim kedaluwarsa (`gym:expire-voucher-claims`, tiap jam) otomatis melepas booking.

## Tugas terjadwal
| Command | Jadwal | Fungsi |
|---|---|---|
| `gym:expire-memberships` | harian 00.05 | Status membership yang lewat masa berlaku → `inactive` |
| `gym:expire-voucher-claims` | tiap jam | Klaim yang lewat masa berlaku → `expired` |
| `gym:send-alerts` | harian 07.00 | Notifikasi stok menipis & membership segera berakhir ke admin/staf |
