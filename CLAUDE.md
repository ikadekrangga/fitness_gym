# CLAUDE.md — NR Gym

Sistem manajemen gym & membership (Laravel 13 + Inertia/Vue 3/TS + PostgreSQL 16).

## Baca dulu
- `docs/PRD.md`: apa yang dibangun, peran, cakupan, kriteria penerimaan.
- `docs/BUSINESS_LOGIC.md`: invarian, alur check-in/checkout/voucher/faktur, state machine, pesan error. **Wajib dibaca sebelum mengubah `app/Services/*`.**
- `docs/API.md`: kontrak endpoint `/api/*`.

## Perintah
```bash
docker compose up -d                       # PostgreSQL (port 5433) + Mailpit (8025)
composer install && npm ci
php artisan migrate:fresh --seed           # akun admin@nrgym.com / staff@nrgym.com, password: password
php artisan db:seed --class=DemoSeeder     # data demo
npm run dev                                # Vite (lokal dilayani Laravel Herd: http://nr_gym.test)

php artisan test --compact                 # Pest (SQLite in-memory)
vendor/bin/pint --dirty                    # format PHP
npm run lint && npm run format && npm run types:check   # ESLint, Prettier, vue-tsc
php artisan wayfinder:generate --with-form # setelah mengubah route
```

## Arsitektur & konvensi
- Alur: `routes/api.php` → middleware `auth:sanctum` + `role:...` → FormRequest (`app/Http/Requests`) → Controller tipis → **Service** (`app/Services`) → Model. Respons: `ApiResponse::success/error` + API Resource.
- Logika bisnis **hanya** di Service/Action. Pelanggaran aturan → `throw new BusinessRuleException('pesan Indonesia')` (422). Jangan `try/catch` lalu mengembalikan `$e->getMessage()`.
- Operasi uang, stok, kuota, dan faktur: `DB::transaction` + `lockForUpdate`. Kunci produk urut `id`. `InvoiceNumberGenerator::next()` hanya di dalam transaksi.
- Pakai Enum (`app/Enums`), jangan string mentah. `role` & `is_active` tidak mass-assignable.
- Master data memakai soft delete. Transaksi tidak pernah dihapus, hanya dibatalkan.
- Membership aktif dihitung dari tanggal (`start_date ≤ now < end_date`), bukan hanya kolom `status`. Perpanjangan = baris periode baru, jangan mengedit `end_date` lama.
- Stok booking voucher dihitung (`Product::availableStock()`), bukan disimpan.
- Waktu: `Asia/Jakarta`. Uang: Rupiah, `decimal(…, 2)` di DB.
- Frontend: halaman di `resources/js/pages`, layout per area (`AdminLayout`, `PortalLayout`, `AuthLayout`), komponen UI `components/nr/*`, token warna `--color-nr-*` di `resources/css/app.css`. Ambil data lewat `composables/useApi.ts`. UI mengikuti Figma (file key `8tKJq7aYRPUjfRNssArLXf`).
- Teks UI dan pesan error dalam Bahasa Indonesia. Kode, komentar, dan nama commit dalam bahasa Inggris.

## Aturan kerja
- Setiap perubahan aturan bisnis: tulis/ubah feature test dulu (`tests/Feature/Api/*`), lalu kode, lalu perbarui `docs/BUSINESS_LOGIC.md` di PR yang sama.
- Test harus lolos di SQLite (lokal) **dan** PostgreSQL (CI). Hindari SQL khusus satu database. Jika terpaksa, cabangkan dengan `DB::getDriverName()`.
- Migrasi baru harus punya `down()` yang benar. Jangan mengubah migrasi yang sudah di-merge.
- Kerja di branch `feat/*` / `fix/*`, lalu PR ke `main` dengan template `.github/pull_request_template.md`. Commit memakai Conventional Commits.
- **Jangan tambahkan trailer `Co-Authored-By: Claude` di commit.**
