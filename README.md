# Mini CRM

Aplikasi Customer Relationship Management sederhana untuk mengelola pelanggan, prospek, tindak lanjut, dan pipeline penjualan.
Proyek semester Pemrograman Web Framework — Vera Dwi Wahyuningsih (NIM 025C00230001).

- Laravel 13 (`laravel/framework ^13`), PHP ^8.3, SQLite (bawaan `.env.example`; MySQL/PostgreSQL opsional)
- Antarmuka Blade + Bootstrap 5.3 + Bootstrap Icons + Chart.js, **semua dibundel lokal lewat Vite** (tanpa CDN, aman untuk demo offline)

## 4 Entitas Standar (Slide 3)

| Tabel | Fungsi |
|---|---|
| `users` | Akun aplikasi (Admin / Sales) |
| `contacts` | Data master prospek & customer, disimpan sekali |
| `leads` | Peluang penjualan, tiap lead menunjuk satu contact |
| `follow_ups` | Riwayat aktivitas tindak lanjut pada lead |

Relasi: User 1–N Contact, Contact 1–N Lead, Lead 1–N Follow-up. Lead berstatus **Won** mengubah `contacts.lifecycle_status` menjadi **Customer** (satu transaksi DB). Lead **Lost** tetap disimpan sebagai riwayat.
Tabel pendukung `audit_logs` berada di luar 4 entitas standar. Entitas lanjutan (Company, PipelineStage, Deal) sengaja tidak disertakan sampai disetujui dosen (lihat `docs/KONSULTASI-DOSEN.md`).

## Peran Pengguna

- **Admin**: kelola data master (customer, lead, follow-up), kelola akun Sales, lihat dashboard dan laporan.
- **Sales**: kelola lead dan customer miliknya, catat follow-up, perbarui status pipeline.

## Instalasi

```bash
composer install
cp .env.example .env          # default: SQLite. Untuk MySQL ubah DB_CONNECTION=mysql lalu isi DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD
touch database/database.sqlite  # hanya untuk SQLite
php artisan key:generate
php artisan migrate --seed    # seed: DemoDataSeeder
npm ci
npm run build
php artisan serve
```

Pengembangan dengan HMR: `npm run dev`. Hapus `public/hot` sebelum demo / pengujian (`rm -f public/hot`) agar CSP tidak melonggar.

## Akun Demo

| Peran | Email | Password |
|---|---|---|
| Admin | admin@crm.test | password |
| Sales | vera@crm.test | password |
| Sales | rian@crm.test | password |

Ganti password sebelum dipakai di luar demo.

## Pengujian

Validasi: jalankan `php artisan test` setelah `composer install`. Rincian: `docs/AUDIT-KEABSAHAN.md`.

```bash
php artisan view:clear
php artisan test
```

Uji visual: DevTools lebar 375px pada Login, Dashboard, Customer, Lead, Pipeline, dan Follow-up.

## Lisensi

Kerangka Laravel berlisensi MIT.

## Pembaruan: grafik dan responsivitas

- **Bug grafik diperbaiki**: `resources/js/crm-dashboard.js` kini mengimpor Chart.js langsung (sebelumnya bergantung pada `window.Chart` yang belum ada saat modul dievaluasi).
- **Dashboard**: grafik tren, sumber lead, **pipeline per tahap**, **Won vs Lost**, dan **aktivitas follow-up per kanal**.
- **Laporan**: grafik lead per tahap, Won vs Lost, kinerja per Sales; tabel responsif; **Ekspor CSV** dan **Cetak / PDF**.
- **Responsif**: header tombol membungkus (`page-head-actions`), tinggi grafik fluid, Kanban scroll-snap, breakpoint tablet, KPI tidak terpotong.
- Setelah menarik pembaruan: `npm install && npm run build`, lalu `php artisan test`.

## Tampilan Login (sesuai gambar modul dosen)

- Markup: `resources/views/auth/login.blade.php` + `resources/views/layouts/guest.blade.php`.
- Gaya: blok `.login-*` pada `resources/css/app.css` (ukuran diukur dari gambar modul: kartu 282px, logo "C" 36px, input 32px, tombol 29px).
- Perilaku UX (toggle mata aksesibel, peringatan Caps Lock, tombol "Memproses…" anti klik ganda): `resources/js/behaviors.js`.
- Setelah mengubah file di atas jalankan `npm install && npm run build` agar `public/build` dibuat ulang oleh Vite.
