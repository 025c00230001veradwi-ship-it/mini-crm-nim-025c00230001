# Audit Keabsahan Proyek (Laravel 13 / PHP ≥ 8.3)

Basis terpilih: **v4-4entitas-bundled-responsif** (4 entitas standar briefing, bersih, UI responsif).
Cabang `main-EDITED` (Company/PipelineStage/Deal/HttpLeadScorer) **tidak digabung**: itu Tier 2 pada
`docs/KONSULTASI-DOSEN.md` (perlu persetujuan dosen) dan menambah entitas di luar struktur standar.

## Cacat nyata yang ditemukan lewat eksekusi dan diperbaiki
| # | Temuan | Perbaikan |
|---|---|---|
| 1 | `npm ci` gagal: `package-lock.json` tidak sinkron (`@popperjs/core` hilang) | lock dibuat ulang |
| 2 | `storage/framework/views/` tidak ada di arsip → 45 tes galat 500 ("valid cache path") | folder + `.gitignore` dipulihkan |
| 3 | `prohibited_with` bukan aturan Laravel → 500 pada Tambah Lead + kontak baru | diganti `Rule::prohibitedIf(...)` |
| 4 | `Model::preventSilentlyDiscardingAttributes` belum aktif | diaktifkan di luar produksi; tes mass-assignment disesuaikan (kini melempar `MassAssignmentException`) |
| 5 | Label audit Contact hanya kode, nama tidak tampil | label `KODE (Nama)` |
| 6 | Tes rapuh: email duplikat, status factory belum di-refresh | diperbaiki |

## Daftar periksa
- `serializable_classes=false`, session `json`, tanpa pengecualian CSRF longgar, tanpa `{!! !!}` → dijaga `ConfigHardeningTest`.
- Konversi Won→Customer memakai transaksi DB; hak akses Sales dijaga Policy (`PrivacyScopingTest`).
- Versi PHP produksi: gunakan rilis 8.3.x terbaru (`php -v`); verifikasi sendiri CVE terbaru di php.net.

## Penggabungan akhir (basis `sah` + aturan domain dari `modul`)

Perubahan dari cabang `modul` yang dibawa ke basis `sah` (aturan Slide 3):
- `LeadPolicy::delete`: lead berstatus Lost tidak boleh dihapus (riwayat Lost wajib tersimpan).
- `ContactRequest`: kontak yang punya lead Won tidak boleh diubah kembali menjadi Prospect.
- `LeadObserver`: jika `contact_id` sebuah lead Won dipindah, kontak lama dan baru sama-sama disinkronkan.
- `LeadController::update`: pembaruan lead dan efek Observer dibungkus `DB::transaction`.
- `DashboardStats` + `dashboard.blade.php`: kartu Total Customer, Total Prospect, Total Lead, Deal Won.
- Tes baru `ModulSlide3Test` dan `docs/UJI-BLACKBOX.md`.

Yang sengaja dipertahankan dari `sah` (bukan dari `modul`):
- `Rule::prohibitedIf` (aturan `prohibited_with` tidak ada di Laravel).
- `preventSilentlyDiscardingAttributes` aktif di luar produksi.
- Bootstrap dan Chart.js dibundel lokal lewat Vite; CSP tanpa `cdn.jsdelivr.net`.
- `ConfigHardeningTest`, `package-lock.json` yang sinkron, folder `storage/framework/views`, workflow CI.
- Berkas cache `bootstrap/cache/packages.php` dan `services.php` dihapus karena dibuat otomatis oleh `composer install`.

STATUS VERIFIKASI (15 Desember 2026, PHP 8.3.35):
- `php artisan migrate:fresh --seed` & `migrate:refresh --seed`: passed (13 migrasi + `DemoDataSeeder`).
- `php artisan test`: 174 passed, 0 failed (703 assertions).
- `php vendor/bin/phpstan analyse --memory-limit=512M`: passed, 0 errors.
- `php vendor/bin/pint --test`: passed.
- `npm run build`: berhasil (`EXIT:0`).
- Audit visual Playwright (19 rute × 4 viewport: 360×800, 768×1024, 1024×768, 1920×1080): 76/76 bersih (0 error, 0 overflow, 0 overlap).
