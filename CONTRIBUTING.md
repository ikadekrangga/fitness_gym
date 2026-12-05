# Panduan Kontribusi

## Alur branch

- `main` selalu dalam kondisi siap rilis dan hanya diubah lewat Pull Request.
- Buat branch dari `main` dengan awalan sesuai jenis pekerjaan:
  `feat/…`, `fix/…`, `refactor/…`, `test/…`, `docs/…`, `chore/…`.
  Contoh: `feat/voucher-claim`, `fix/invoice-race-condition`.

## Pesan commit: Conventional Commits

```
<jenis>(<area opsional>): <ringkasan singkat, kalimat perintah>

<isi opsional: alasan perubahan, bukan daftar file>
```

Contoh: `fix(payment): kunci baris produk saat checkout agar stok tidak minus`.

## Pull Request

1. Satu PR untuk satu tujuan. Pecah perubahan besar menjadi beberapa PR.
2. Isi template PR, termasuk langkah pengujian untuk QA.
3. Minimal **1 approval** dari anggota tim lain dan CI harus hijau sebelum merge.
4. Gunakan *squash merge* agar riwayat `main` tetap rapi.

## Standar kode backend

- Validasi input di **FormRequest**, bukan di controller.
- Controller tidak berisi `try/catch` atau query bisnis. Logika bisnis ditaruh di **Service**.
- Operasi yang menulis lebih dari satu tabel wajib memakai `DB::transaction`.
  Gunakan `lockForUpdate()` saat membaca data yang akan diubah, misalnya stok atau kuota.
- Pakai **enum** (`app/Enums`) untuk nilai tetap, bukan string bebas.
- Bentuk JSON keluaran ditentukan oleh **API Resource**. Jangan mengembalikan model mentah.
- Jangan mengubah migrasi yang sudah di-merge. Buat migrasi baru, dan pastikan `down()` berjalan.
- Setiap bug yang diperbaiki dan setiap fitur baru disertai **feature test** Pest.

## Sebelum push

```bash
./vendor/bin/pest
composer lint            # merapikan gaya kode PHP
npm run format && npm run lint
```
