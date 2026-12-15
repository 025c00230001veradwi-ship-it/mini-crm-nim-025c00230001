# Pemetaan Materi Pemrograman Web Framework → Kode mini-crm-v13

| Pertemuan | Materi | Penerapan di proyek | Berkas utama |
|---|---|---|---|
| 1 | Konsep framework, MVC, kelebihan Laravel | Model (Eloquent) – View (Blade) – Controller dipisah; logika bisnis di `app/Services/Crm` | `app/Models`, `resources/views`, `app/Http/Controllers`, `app/Services/Crm` |
| 2 | Struktur folder, routing dasar, environment | Struktur standar Laravel + `Services/`, `Policies/`, `Enums/`, `View/Composers/`. Konfigurasi lewat `.env` (`APP_TIMEZONE`, `APP_LOCALE`, DB); `env()` hanya dipakai di `config/` | `.env.example`, `config/app.php` |
| 3 | Routing: web routes, parameter, named route | Semua rute bernama (`contacts.index`, `leads.status`, `admin.audit-logs.index`); `Route::pattern` membatasi parameter angka; grup `middleware`, `prefix`, `name`; route model binding | `routes/web.php` |
| 4 | Controller & resource controller | `Route::resource` + `->only()/->except()`; single-action controller (`LeadScoreController`); aksi status pipeline (`LeadController::updateStatus` → `LeadPipelineService::transitionFor` + `LeadObserver`); Form Request (`UserRequest::withValidator/payload`, `LeadRequest`, `ContactRequest`, `FollowUpRequest`, `UpdateLeadStatusRequest`); `authorize()` via Policy; seluruh controller tipis (`DashboardController`, `ContactController`, `LeadController`, `FollowUpController`, `ReportController`, `UserController`) | `app/Http/Controllers`, `app/Http/Requests` |
| 5 | View & Blade: sintaks, layout | `@extends/@section/@yield`, `@include`, `@stack/@push`, `@forelse`, `@csrf/@method/@error/@selected`, `@can` (menyembunyikan tombol sesuai Policy), `CrmLayoutComposer` untuk menu & reminder di `crm.blade.php`, komponen anonim `<x-card>`, `<x-table>`, `<x-row-actions>`, `<x-status-badge>`; halaman error kustom | `resources/views/layouts/crm.blade.php`, `app/View/Composers/CrmLayoutComposer.php`, `resources/views/components` |
| 6 | Database & migration, konsep ORM | Migrasi berurutan dengan foreign key (`restrictOnDelete`/`nullOnDelete`/`cascadeOnDelete`), `down()` lengkap, indeks komposit untuk kueri `ownedBy()`; seeder & factory | `database/migrations`, `database/seeders`, `database/factories` |
| 7 | Model & Eloquent, query builder | Relasi `belongsTo`/`hasMany`/`hasManyThrough`; scope (`ownedBy`, `search`, `active`, `scheduledFor`); `$fillable` ketat (status pipeline tidak mass-assignable); `casts()`; accessor/mutator `Attribute`; eager loading `with()`/`withCount()`/`withMax()`; query builder `DB::table` di `DashboardStats::channelActivity()` + agregasi SQL | `app/Models`, `app/Services/Crm/DashboardStats.php` |

## Format ekspor CSV (referensi `customers-*.csv`)
Header ekspor sama persis dengan berkas referensi, termasuk kolom **Kontak Terakhir**
(tanggal follow-up terakhir via `Contact::followUps()` + `withMax`). Dijaga oleh `MateriFrameworkTest`.

## Cara verifikasi
```bash
composer install && cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed
vendor/bin/phpunit && vendor/bin/phpstan analyse
npm install && npm run build
```
