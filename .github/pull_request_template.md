## Ringkasan

<!-- Apa yang diubah dan kenapa. Tautkan task/issue terkait. -->

## Jenis perubahan

- [ ] fix: perbaikan bug
- [ ] feat: fitur baru
- [ ] refactor / chore / docs / test

## Cara menguji

<!-- Langkah untuk reviewer/QA, termasuk akun seeder yang dipakai. -->

## Checklist

- [ ] Test baru/terdampak ditulis dan `./vendor/bin/pest` lulus
- [ ] `composer lint:check`, `npm run lint:check`, `npm run format:check`, `npm run types:check` lulus
- [ ] Migrasi baru bisa di-rollback (`php artisan migrate:rollback`)
- [ ] Perubahan kontrak API sudah diperbarui di `docs/API.md`
- [ ] Tidak ada secret / `.env` yang ikut ter-commit
