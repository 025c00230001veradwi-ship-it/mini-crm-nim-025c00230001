# Patch siap pakai: kanal "Kunjungan" (JANGAN diterapkan sebelum dosen setuju)

Slide 3 menetapkan `channel` = Phone / WhatsApp / Email / Meeting. Terapkan hanya bila dosen mengizinkan.

1. Tambah `case Visit = 'Kunjungan';` di `app/Enums/FollowUpChannel.php` dan `FollowUpChannel::Visit->value` di `FollowUp::CHANNELS`.
2. Ikon: tambahkan `'Kunjungan' => 'bi-geo-alt'` pada `$channelIcon` di `resources/views/follow-ups/index.blade.php`.
3. Migrasi (kolom `channel` saat ini `enum`; ubah menjadi string agar penambahan kanal berikutnya cukup di kode):

```php
// database/migrations/2026_12_04_000001_change_follow_up_channel_to_string.php
public function up(): void
{
    Schema::table('follow_ups', fn (Blueprint $t) => $t->string('channel', 20)->change());
}
public function down(): void
{
    Schema::table('follow_ups', fn (Blueprint $t) => $t->enum('channel', ['Phone', 'WhatsApp', 'Email', 'Meeting'])->change());
}
```
Catatan: `down()` gagal bila sudah ada baris bernilai `Kunjungan`. Validasi `Rule::in(FollowUp::CHANNELS)` tetap menjaga nilai yang boleh masuk.
4. Perbarui tes yang menghitung jumlah kanal (bila ada) dan jalankan `php artisan migrate:fresh --seed && php artisan test`.
