# Arsitektur mini-crm-v13

## Lapisan
| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Route + Middleware | `routes/web.php`, `app/Http/Middleware` | Autentikasi, akun aktif, header keamanan (global di grup `web`) |
| Form Request | `app/Http/Requests` | Otorisasi (via Policy) dan **semua** validasi input |
| Controller | `app/Http/Controllers` | Tipis: authorize → panggil service → response |
| Service | `app/Services/Crm`, `Audit`, `LeadScoring` | Alur bisnis, transaksi multi-tabel, ekspor, agregasi laporan (`LeadReport`) |
| Model | `app/Models` | Relasi, cast, **Local Scope** (`ownedBy`, `search`, `filter`, `atStage`, …) |
| Policy | `app/Policies` | Hak akses per entitas (Contact, Lead, FollowUp, AuditLog, User) |
| View | `resources/views`, `resources/views/components` | Blade + komponen `x-card`, `x-table`, `x-status-badge`, `x-row-actions` |

## Skema (4 entitas standar Slide 3)
```
users 1──* contacts (assigned_sales_id)
users 1──* leads    (assigned_sales_id)
contacts 1──* leads
leads 1──* follow_ups (created_by → users)
audit_logs (user_id, action, model_type, model_id, description, changes, ip_address)  # log keamanan, bukan entitas domain
```
- `contacts.company_name` adalah teks biasa; tidak ada tabel `companies`.
- Tidak ada tabel `deals` maupun `pipeline_stages`. Pipeline adalah kolom `leads.pipeline_status` (New / Contacted / Qualified / Won / Lost).

## Konversi otomatis Won → Customer
`PATCH leads/{lead}/status` → `UpdateLeadStatusRequest` → `LeadPipelineService::transition()`.
Service menyimpan lead di dalam `DB::transaction`; `App\Observers\LeadObserver` (didaftarkan dengan atribut `#[ObservedBy]` pada model `Lead`) otomatis:
- mengubah `contacts.lifecycle_status` menjadi **Customer** saat lead menjadi Won;
- mengembalikan ke **Prospect** bila lead keluar dari Won dan kontak tidak punya lead Won lain;
- tidak mengubah kontak saat lead menjadi Lost (riwayat lead dan `lost_reason` tetap tersimpan).
Observer berjalan sinkron di transaksi yang sama, sehingga lead dan kontak berubah bersama atau dibatalkan bersama. Pembaruan massal lewat query builder tidak memicu observer.

## Dashboard
`DashboardController` merender view dan masih menghitung sendiri jumlah aktivitas per kanal serta daftar follow-up/lead terbaru (akan dipindah ke service); metrik utama dihitung `App\Services\Crm\DashboardStats` dengan SQL `COUNT/SUM ... GROUP BY` (memori O(1), tanpa hydration model untuk agregasi), termasuk lead per tahap dan tren 6 bulan. Visualisasi memakai Chart.js yang diimpor langsung di `crm-dashboard.js` dan `crm-report.js`: tren, sumber lead, pipeline per tahap, Won vs Lost, dan aktivitas per kanal (dashboard); lead per tahap, Won vs Lost, kinerja per Sales (Laporan, plus ekspor CSV `reports.export` dan cetak).

## Keamanan frontend (CSP)
`script-src` tidak memakai `'unsafe-inline'`. Skrip berada di `resources/js` (`crm.js`, `crm-layout.js`, `crm-dashboard.js`, `crm-report.js`, `behaviors.js`) dan di-bundle Vite; data awal dikirim lewat `<script type="application/json">`. Atribut `onclick/onsubmit/onchange` diganti `data-confirm`, `data-autosubmit`, `data-submit-form`. Catatan: Alpine (layout Breeze) memakai evaluasi ekspresi dan memerlukan build CSP-nya bila `x-data` kelak diaktifkan di halaman CRM.

## Analisis statis
PHPStan Level 6 (`phpstan.neon`); kode CRM wajib 0 error tanpa baseline.

## Local Scope yang tersedia
- `ownedBy($user)` (trait `OwnedByUser`; `visibleTo` = alias): Admin semua, Sales miliknya.
- `Lead`: `search`, `atStage`, `withPriority`, `fromSource`, `active`.
- `Contact`: `search`, `filter(array)` (daftar putih kolom + rentang tanggal).

## Standar
- Controller maksimal ±10 baris per aksi; validasi hanya di Form Request.
- Setiap tabel yang disaring kepemilikan memakai `ownedBy`, bukan `where` manual.
- Model baru yang perlu jejak: `use Auditable;`.
- CSS CRM ada di `resources/css/crm.css` (entry Vite terpisah dari `app.css` karena `app.css` memuat Tailwind preflight yang bentrok dengan Bootstrap di layout CRM).
- Perubahan status lead dan perubahan kontak akibat Won dilakukan dalam satu transaksi (`LeadPipelineService` + `LeadObserver`).
- Otorisasi follow-up dicek di `FollowUpRequest` (sebelum validasi) lewat `FollowUpPolicy`.
- CI (`.github/workflows/ci.yml`): Pint, PHPStan, `php artisan test`, `npm run build` pada setiap push/PR.
