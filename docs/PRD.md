# PRD — NR Gym: Sistem Informasi Manajemen Gym & Membership

| | |
|---|---|
| Versi | 1.0 (7 Des 2026) — mencerminkan `main` setelah PR #2, #4, #5 |
| Pemilik produk | Kadek (Project Manager) |
| Repo | `ikadekrangga/fitness_gym` |
| Desain | Figma "NR Gym – UI Design" (file key `8tKJq7aYRPUjfRNssArLXf`) |
| Dokumen terkait | [`BUSINESS_LOGIC.md`](BUSINESS_LOGIC.md) (aturan & alur detail), [`API.md`](API.md) (kontrak endpoint) |

> Dokumen ini menjelaskan **apa** yang dibangun dan **untuk siapa**. Aturan bisnis, state machine, dan urutan transaksi ada di `BUSINESS_LOGIC.md`. Jika keduanya berbeda dengan kode, **kode + test adalah sumber kebenaran**; perbarui dokumen di PR yang sama.

---

## 1. Latar belakang & masalah

NR Gym adalah gym skala kecil–menengah yang selama ini mencatat member, presensi, dan penjualan secara manual. Akibatnya:

- Status membership (aktif / habis) sulit dicek cepat di meja depan.
- Penjualan suplemen & minuman tidak terhubung ke stok, sehingga stok sering selisih.
- Nomor faktur tidak konsisten dan laporan pendapatan harus direkap manual.
- Promo dibagikan tanpa batas kuota sehingga sulit dikendalikan.
- Member tidak punya cara melihat masa aktif, riwayat, atau promo sendiri.

## 2. Tujuan

| # | Tujuan | Ukuran keberhasilan |
|---|---|---|
| G1 | Presensi member cepat dan valid | Check-in ≤ 3 klik; tidak mungkin check-in tanpa membership aktif |
| G2 | Penjualan tercatat dan stok akurat | Setiap penjualan mengurangi stok secara atomik; stok tidak pernah negatif |
| G3 | Keuangan dapat diaudit | Faktur unik `INV-YYYYMMDD-NNNN`; pembatalan menyimpan siapa, kapan, alasan |
| G4 | Promo terkendali | Voucher berkuota, maksimal 1 klaim per member, stok promo dibooking |
| G5 | Member mandiri | Member dapat melihat masa aktif, presensi, transaksi, dan klaim voucher sendiri |
| G6 | Kualitas setara industri | Test otomatis untuk semua aturan bisnis; CI hijau di PostgreSQL |

### Non-goals (di luar cakupan v1)
- Pembayaran online / payment gateway (pembayaran tetap di kasir; status `pending` disiapkan untuk masa depan).
- Penjadwalan kelas, personal trainer, dan booking alat.
- Multi-cabang.
- Aplikasi mobile native (web responsif saja).
- Akuntansi lengkap (jurnal, pajak).

## 3. Persona & peran

| Peran | Siapa | Akses |
|---|---|---|
| `admin` | Pemilik / manajer gym | Semua fitur back office + master data (edit/hapus), pembatalan transaksi & membership, voucher, manajemen akun staf, angka pendapatan |
| `staff` | Resepsionis / kasir | Operasional harian: pelanggan (lihat & tambah), presensi, kasir, riwayat transaksi, lihat produk & voucher, notifikasi. **Tidak** melihat angka pendapatan di dasbor |
| `customer` | Member gym | Portal member: beranda (masa aktif), promo & klaim voucher, voucher saya, profil |
| Publik | Calon member | Landing page, daftar akun member, login, lupa kata sandi |

Aturan peran:
- Registrasi publik **selalu** membuat akun `customer` + data `customers` yang tertaut.
- Akun `admin`/`staff` hanya dibuat oleh admin.
- Akun nonaktif (`is_active = false`) tidak bisa login.
- Setelah login: `customer` → `/portal`, `admin`/`staff` → `/dashboard`.

## 4. Ruang lingkup fitur

Prioritas: **P0** = wajib v1 (sudah dibangun), **P1** = sudah dibangun, nilai tambah, **P2** = backlog.

### 4.1 Autentikasi (P0)
- Login email + kata sandi (Fortify, sesi cookie). Rate limit 5/menit per email+IP.
- Daftar member: nama, email, nomor HP (wajib, unik), kata sandi.
- Lupa & reset kata sandi lewat email.
- 2FA opsional (Fortify).
- API untuk klien non-browser: `POST /api/login` → Bearer token Sanctum (kedaluwarsa 7 hari).

### 4.2 Dasbor admin/staf (P0)
- Kartu: total pelanggan (+ baru bulan ini), membership aktif, membership segera berakhir (≤ 7 hari), kunjungan hari ini vs kemarin, produk stok menipis (≤ 5).
- Khusus admin: pendapatan hari ini, total pendapatan, grafik pendapatan 7 hari.

### 4.3 Pelanggan (P0)
- Daftar dengan pencarian (nama/HP/email), tab status **Semua / Aktif / Segera berakhir / Tidak aktif** beserta jumlahnya, filter paket.
- Tambah pelanggan (staf & admin). Edit & hapus (admin; hapus = soft delete).
- Detail: membership, riwayat transaksi, riwayat kunjungan.
- Ekspor CSV.

### 4.4 Produk & kategori (P0)
- Tipe produk: `Membership` (punya durasi hari, tanpa stok), `Suplemen`, `Drink`, `Insidentil` (stok opsional).
- CRUD produk & kategori (admin). Hapus = arsip (soft delete + nonaktif).
- Manajemen voucher ada di halaman Produk (lihat 4.8).

Katalog awal (seeder):

| Produk | Tipe | Harga | Durasi / Stok |
|---|---|---|---|
| Daily One Day Pass | Membership | Rp20.000 | 1 hari |
| Monthly Membership (Paket Bulanan) | Membership | **Rp150.000** | 30 hari |
| 2 Months Membership | Membership | Rp270.000 | 60 hari |
| 3 Months Membership | Membership | Rp400.000 | 90 hari |
| Air Mineral 600ml / 1.5L | Drink | Rp5.000 / Rp10.000 | 100 / 50 |
| Isotonic Drink | Drink | Rp12.000 | 40 |
| Whey Protein Sachet / 1kg | Suplemen | Rp25.000 / Rp350.000 | 30 / 15 |
| Creatine Monohydrate 300g | Suplemen | Rp180.000 | 20 |
| Pre-Workout Sachet | Suplemen | Rp20.000 | 25 |
| BCAA Drink | Suplemen | Rp18.000 | 35 |

### 4.5 Presensi / Check-in (P0)
Satu layar di meja depan dengan tiga aksi:
1. **Kunjungan** — member dengan membership aktif langsung tercatat masuk.
2. **Daftar membership** — pelanggan tanpa membership aktif membeli paket lalu check-in.
3. **Perpanjang** — membeli periode baru yang dimulai setelah periode berjalan habis, lalu check-in.

Termasuk: daftar kunjungan hari ini dan tombol check-out. Voucher (mis. `MEMBER10`) bisa dipakai saat beli paket.

### 4.6 Kasir / POS (P0)
- Pilih pelanggan, tambah produk retail ke keranjang, atur jumlah, terapkan kode voucher per item, pilih metode bayar (`cash` / `transfer` / `qris`).
- Validasi stok real-time; modal sukses menampilkan nomor faktur.
- Paket membership **tidak** dijual di kasir (hanya lewat Presensi).

### 4.7 Riwayat transaksi (P0)
- Filter periode (hari ini / minggu / bulan / rentang tanggal), status, metode, pencarian faktur/nama.
- Kartu ringkasan: jumlah transaksi, pendapatan (lunas), jumlah dibatalkan.
- Detail item + diskon. Batalkan transaksi (admin, dengan alasan). Ekspor CSV.

### 4.8 Voucher promo berkuota (P1)
Model "voucher TikTok": kuota terbatas, siapa cepat dia dapat.
- Admin membuat voucher: kode, nama, produk terkait (opsional), diskon persen/nominal, kuota, periode klaim, masa berlaku per klaim (hari), batas akhir pemakaian.
- Member mengklaim dari portal; satu member hanya satu klaim per voucher.
- Voucher yang terikat produk berstok **membooking 1 unit** sampai dipakai atau kedaluwarsa.
- Status tampilan di portal: `available`, `claimed`, `sold_out` (kuota habis), `out_of_stock` (stok promo habis).
- Dipakai di kasir/presensi dengan menyebutkan kode; diskon berlaku untuk **1 unit**.
- Seed: `WHEY20` (20% Whey 1kg, kuota 20), `MEMBER10` (10% Paket Bulanan, kuota 50), `MINERAL15` (15% Air Mineral 600ml, kuota 30).

### 4.9 Portal member (P1)
- **Beranda**: membership berjalan, "aktif sampai" (termasuk perpanjangan antre), 5 kunjungan & transaksi terakhir, tombol Perpanjang (menampilkan paket; pembayaran tetap di kasir).
- **Riwayat** (`/portal/history`): seluruh kunjungan dan transaksi milik member, dipisah per tab (`?tab=visits|payments`) dan dipaginasi.
- **Promo**: daftar voucher yang bisa diklaim beserta sisa kuota.
- **Voucher Saya**: tab aktif / terpakai / kedaluwarsa.
- **Profil**: ubah nama, email, HP, alamat (tersinkron ke data pelanggan).

### 4.10 Pengaturan & akun staf (P1)
- Admin: daftar, tambah, ubah peran, nonaktifkan akun admin/staf.
- Pengaman: tidak bisa menonaktifkan/menurunkan diri sendiri; minimal satu admin aktif.
- Semua pengguna: profil, kata sandi, 2FA.
- Tampilan hanya mode terang: token desain `--color-nr-*` tidak punya varian gelap, jadi preferensi gelap dari sistem atau cookie diabaikan.

### 4.11 Notifikasi & tugas terjadwal (P1)
- Lonceng notifikasi (admin & staf): stok menipis, membership segera berakhir.
- Terjadwal (zona waktu Asia/Jakarta): kedaluwarsakan membership 00:05, kedaluwarsakan klaim voucher tiap jam, kirim peringatan 07:00.

### 4.12 Backlog (P2)
- Pembayaran online (status `pending` + webhook gateway).
- Struk cetak / PDF faktur, kirim faktur via email/WhatsApp.
- Check-in via QR code kartu member.
- Laporan bulanan (pendapatan per kategori, retensi member).
- Audit log umum (selain pembatalan).
- Penanganan `npm audit` (21 kerentanan di dependensi dev).

## 5. Alur pengguna utama

```mermaid
flowchart LR
    S([START]) --> L[Landing]
    L --> R[Daftar member] --> P[Portal member]
    L --> LG[Login]
    LG -->|customer| P
    LG -->|admin / staff| D[Dasbor]
    P --> PR[Promo: klaim voucher] --> VS[Voucher Saya]
    D --> CI[Presensi] --> E([END])
    D --> K[Kasir] --> E
    D --> RT[Riwayat transaksi] --> E
    VS -.->|kode ditunjukkan| K
```

## 6. Kebutuhan non-fungsional

| Area | Kebutuhan |
|---|---|
| Konsistensi data | Semua operasi uang/stok/kuota dalam satu transaksi DB dengan row lock; tidak ada stok negatif, faktur ganda, atau kuota terlampaui walau ada request bersamaan |
| Keamanan | Otorisasi per peran di route API **dan** web; rate limit login 5/menit & API 120/menit; pesan error 500 tidak membocorkan detail; mass assignment `role`/`is_active` dilindungi |
| Audit | Transaksi menyimpan kasir (`user_id`), pembatalan menyimpan `cancelled_by`, `cancelled_at`, `cancel_reason`; data master dihapus dengan soft delete |
| Waktu | `APP_TIMEZONE=Asia/Jakarta`; "hari ini" mengikuti WIB |
| Format | Mata uang Rupiah tanpa desimal di UI; tanggal format Indonesia |
| Kinerja | Daftar dipaginasi (bawaan 25, maks 100); ekspor memakai lazy collection |
| Kualitas | Pest (feature test per aturan bisnis), Pint, ESLint, Prettier, vue-tsc; CI di PostgreSQL 16 (PHP 8.4 & 8.5) |
| UI | Mengikuti Figma: hijau pastel `#A8D8B7` + hitam `#111412`, font Instrument Sans, responsif |

## 7. Tech stack

Laravel 13 · Inertia + Vue 3 + TypeScript · Tailwind v4 · PostgreSQL 16 (Docker, port 5433) · Fortify · Sanctum · Wayfinder · Pest · GitHub Actions · Mailpit (email lokal) · Laravel Herd (dev lokal Windows).

## 8. Kriteria penerimaan (ringkas)

- [ ] Staf tidak bisa check-in pelanggan tanpa membership aktif (422 dengan pesan jelas).
- [ ] Perpanjangan saat masih aktif menambah periode setelah `end_date` terakhir, bukan menimpa.
- [ ] Penjualan melebihi stok tersedia ditolak; stok berkurang tepat sesuai jumlah terjual.
- [ ] Dua kasir bayar bersamaan mendapat nomor faktur berbeda.
- [ ] Pembatalan mengembalikan stok, membatalkan periode membership terkait, dan mengembalikan voucher yang masih berlaku.
- [ ] Klaim voucher ke-(kuota+1) ditolak; klaim kedua oleh member yang sama ditolak.
- [ ] Staf tidak melihat angka pendapatan; customer tidak bisa membuka halaman back office (403).
- [ ] Semua test hijau di CI.

## 9. Risiko & asumsi

| Risiko / asumsi | Mitigasi |
|---|---|
| Tugas terjadwal tidak jalan di server | Status membership aktif tetap dihitung dari tanggal (`start_date ≤ now < end_date`), bukan hanya kolom `status` |
| Pembayaran hanya di kasir | Portal hanya menampilkan pilihan paket; tidak ada transaksi dari portal |
| Data demo acak | `DemoSeeder` hanya membeli item yang stoknya cukup (PR #5) |
