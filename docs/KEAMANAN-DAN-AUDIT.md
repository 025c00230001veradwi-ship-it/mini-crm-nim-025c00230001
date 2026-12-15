# Keamanan, Privasi, dan Jejak Audit

## Otorisasi
Semua akses data lewat Policy + scope `ownedBy`. Sales tidak dapat melihat/mengubah/menghapus Contact, Lead, atau FollowUp milik Sales lain (diuji di `PrivacyScopingTest`). Halaman `Jejak Audit` dan pengelolaan pengguna hanya untuk Admin.

## Header HTTP (`SecurityHeaders`, global grup `web`)
`X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Content-Security-Policy` (sumber eksternal hanya jsDelivr dan Bunny Fonts; `'unsafe-inline'` masih diperlukan layout), HSTS hanya pada HTTPS.
Langkah lanjutan: hapus `'unsafe-inline'` dengan nonce setelah skrip inline dipindah ke Vite.

## Audit log
Trait `Auditable` memakai `static::created/updated/deleted` pada model Contact, Lead, FollowUp, User. Kolom: `user_id`, `action`, `model_type`, `model_id`, `description`, `changes` (JSON lama→baru), `ip_address`. Kata sandi dan `remember_token` tidak pernah disimpan nilainya.

## Checklist tinjauan kode
- Tidak ada `{!! !!}` di Blade (sudah dicek).
- Tidak ada `$guarded = []` pada model bisnis (hanya `AuditLog`, yang hanya ditulis service).
- Operasi multi-tabel dibungkus `DB::transaction()` (pipeline, konversi, ubah pemilik kontak).
- `Model::preventLazyLoading()` aktif di luar produksi (pelanggaran dicatat ke log).
