# Catatan Konsultasi Dosen (fitur modul referensi `Mini_CRM`)

Acuan utama: **Slide 3 – Struktur Data Standar** ("nama field boleh menyesuaikan, makna data harus sama").

## Tier 1 – sudah dikerjakan (aditif, tidak mengubah struktur standar)
| Fitur | Dasar aman |
|---|---|
| Segmen Regular / Prioritas / VIP (`ContactSegment`) + KPI VIP | Kolom `contacts.segment` sudah ada; hanya dibatasi nilainya. Data lama tetap valid. |
| Tambah Lead + kontak Prospect baru | Struktur tetap: `leads.contact_id` wajib terisi. Dibuat dalam `DB::transaction` agar tidak ada kontak yatim. |
| `follow_ups.reminder_minutes` (nullable) + tampilan bell | Kolom tambahan boleh kosong; 8 kolom standar Slide 3 tidak berubah. |
| Throttle `crm-actions` (60/menit/pengguna), indeks `lifecycle_status` & `segment` | Non-fungsional, tidak mengubah data. |

## Tier 1b – sudah dilepas agar sesuai Slide 3 (4 entitas)
| Perubahan | Dasar |
|---|---|
| Company, Deal, PipelineStage dihapus (model, controller, rute, view, migrasi, tes) | Slide 3 menetapkan 4 entitas dan "Tanpa Redundansi Data". `contacts.company_name` tetap dipakai. |
| Konversi Won → Customer dipindah ke `LeadObserver` | Slide 3: "Lead status Won → Contact lifecycle_status berubah menjadi Customer". |
| Lead Scoring murni aturan PHP, `ml-service/` dan label AI dihapus | Tidak ada di Slide 3. |
| `audit_logs` dipertahankan sebagai log keamanan, bukan entitas domain | Tanyakan dosen bila dianggap melanggar batas 4 tabel. |

## Tier 2 – tanyakan ke dosen sebelum dikerjakan
| Fitur | Mengapa perlu persetujuan |
|---|---|
| Kanal **Kunjungan** | Slide 3 menetapkan channel = Phone / WhatsApp / Email / Meeting. Kolom `channel` bertipe `enum` di database, jadi perlu migrasi ubah kolom. |
| Tab **Dibatalkan** pada follow-up | Menambah status baru yang tidak ada di struktur standar. |
| Follow-up berdiri sendiri (tanpa Lead / untuk Customer) | Slide 3: `followups.lead_id` wajib; 1 Lead memiliki banyak Follow-ups. Mengubahnya memutus relasi standar. |
| Drag & drop Kanban + probabilitas per tahap | Pipeline standar hanya 5 status (New/Contacted/Qualified/Won/Lost); persentase 10–80% mengasumsikan tahap Proposal/Negotiation. |

Saran cara bertanya: kirim tabel Tier 2 ini ke dosen dan minta jawaban per baris (boleh / tidak / boleh sebagai nilai tambah).

## Referensi
- Laravel 13 – Database Transactions: <https://laravel.com/docs/13.x/database#database-transactions>
- Laravel 13 – Rate Limiting (abstraksi cache): <https://laravel.com/docs/13.x/rate-limiting> ; limiter rute: bagian *Rate Limiting* pada <https://laravel.com/docs/13.x/routing>
- Laravel 13 – Validation (`required_without`, `prohibited_with`, `Rule::in`): <https://laravel.com/docs/13.x/validation>
- Laravel 13 – Migrations (indeks, `after`): <https://laravel.com/docs/13.x/migrations>
- MySQL – cara indeks dipakai: <https://dev.mysql.com/doc/refman/8.0/en/mysql-indexes.html>

## Catatan pencarian `LIKE '%kata%'`
Pola dengan wildcard di depan tidak dapat memakai indeks B-tree biasa, jadi indeks `name`/`email` tidak mempercepatnya. Untuk data besar: pakai pencarian awalan (`kata%`) atau indeks FULLTEXT (MySQL) / Laravel Scout. Untuk skala tugas semester, cukup dicatat sebagai batasan.
