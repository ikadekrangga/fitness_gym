# NR Gym: Sistem Informasi Manajemen Gym & Membership

Aplikasi manajemen gym: presensi (check-in), kasir, membership, produk, riwayat transaksi,
manajemen staf, portal member, dan voucher promo berkuota.

**Stack:** Laravel 13 · Inertia.js + Vue 3 · PostgreSQL 16 · Sanctum · Fortify · Pest

## Menjalankan secara lokal

Prasyarat: PHP 8.4+, Composer, Node 22+, Docker.

```bash
cp .env.example .env
docker compose up -d          # PostgreSQL (port 5433) + Mailpit (http://localhost:8025)
composer install && npm ci
php artisan key:generate
php artisan migrate --seed
composer run dev              # server, queue, log, dan Vite sekaligus
```

Akun seeder: `admin@nrgym.com` (admin) dan `staff@nrgym.com` (staf), kata sandi `password`.

Jadwal otomatis (masa aktif, voucher kedaluwarsa, notifikasi) berjalan lewat scheduler.
Di server, tambahkan cron berikut:

```
* * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

## Pengujian dan kualitas kode

```bash
./vendor/bin/pest            # test (SQLite in-memory secara default)
composer lint:check          # Pint (PSR-12 / preset Laravel)
npm run lint:check && npm run format:check && npm run types:check
```

CI (GitHub Actions) menjalankan test terhadap **PostgreSQL** dan semua pemeriksaan di atas
pada setiap pull request.

## Arsitektur backend

```
Route (routes/api.php, middleware auth:sanctum + role:...)
  → FormRequest   validasi input (app/Http/Requests)
  → Controller    tipis, tanpa try/catch (app/Http/Controllers/Api)
  → Service       aturan bisnis + DB::transaction + row lock (app/Services)
  → Model         Eloquent dengan enum cast & relasi (app/Models, app/Enums)
  → Resource      bentuk JSON keluaran (app/Http/Resources)
```

- Semua respons API memakai amplop `{ success, message, data, errors?, meta? }` (`App\Helpers\ApiResponse`).
- Error ditangani terpusat di `bootstrap/app.php`: 401 / 403 / 404 / 422 / 429 / 500
  dengan format yang sama dan tanpa membocorkan detail error di produksi.
- Pelanggaran aturan bisnis dilempar sebagai `BusinessRuleException` (HTTP 422).
- Data master (pelanggan, produk, kategori) memakai *soft delete*. Foreign key ke data
  transaksi bersifat `RESTRICT`, sehingga riwayat keuangan tidak bisa ikut terhapus.

Kebutuhan produk ada di [`docs/PRD.md`](docs/PRD.md), aturan dan alur bisnis di
[`docs/BUSINESS_LOGIC.md`](docs/BUSINESS_LOGIC.md), dan dokumentasi endpoint di [`docs/API.md`](docs/API.md). Panduan kontribusi ada di
[`CONTRIBUTING.md`](CONTRIBUTING.md).
