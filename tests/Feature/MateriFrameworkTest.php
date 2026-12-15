<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\ContactCsvExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Menguji penerapan materi: environment, routing, Blade, Eloquent, dan format CSV referensi. */
class MateriFrameworkTest extends TestCase
{
    use RefreshDatabase;

    /** Header persis mengikuti berkas referensi customers-*.csv. */
    private const HEADER_REFERENSI = [
        'Kode', 'Nama', 'Tipe', 'Perusahaan', 'Email', 'Telepon', 'Website', 'Industri', 'Kota', 'Provinsi',
        'Kode Pos', 'Alamat', 'Status', 'Segmen', 'Sumber', 'Sales', 'Jumlah Lead', 'Kontak Terakhir', 'Terdaftar',
    ];

    public function test_environment_memakai_zona_waktu_dan_bahasa_indonesia(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
    }

    public function test_parameter_rute_non_angka_ditolak_dengan_404(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/leads/abc')->assertNotFound();
        $this->actingAs($admin)->get('/contacts/abc/edit')->assertNotFound();
    }

    public function test_rute_admin_memakai_prefix_dan_nama_bergrup(): void
    {
        $this->assertSame('/admin/audit-logs', route('admin.audit-logs.index', absolute: false));
    }

    public function test_ekspor_csv_mengikuti_header_referensi_dan_mengisi_kontak_terakhir(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::factory()->ownedBy($admin)->create();
        $lead = Lead::factory()->forContact($contact)->create();
        FollowUp::factory()->create(['lead_id' => $lead->id, 'activity_datetime' => '2026-11-20 09:00:00']);

        $csv = $this->actingAs($admin)->get(route('contacts.export'))->streamedContent();
        $baris = array_filter(array_map(
            fn (string $l) => rtrim($l, "\r"),
            explode("\n", ltrim($csv, "\xEF\xBB\xBF")),
        ), fn (string $l) => $l !== '');
        $rows = array_map(fn ($l) => str_getcsv($l, ';'), array_values($baris));

        $this->assertSame(self::HEADER_REFERENSI, $rows[0]);
        $this->assertSame(self::HEADER_REFERENSI, ContactCsvExporter::HEADERS);
        $this->assertSame('20/11/2026', $rows[1][17]);
    }

    public function test_tombol_ubah_dan_hapus_disembunyikan_dari_pengguna_tanpa_hak(): void
    {
        $vera = User::factory()->sales()->create();
        $rian = User::factory()->sales()->create();
        $milikRian = Contact::factory()->ownedBy($rian)->create();

        $this->actingAs($vera);
        $html = Blade::render(
            '<x-row-actions :show="\'/s\'" :edit="\'/e\'" :destroy="\'/d\'" :model="$m" />',
            ['m' => $milikRian],
        );

        $this->assertStringContainsString('/s', $html);
        $this->assertStringNotContainsString('href="/e"', $html);
        $this->assertStringNotContainsString('action="/d"', $html);
    }

    public function test_tombol_ubah_dan_hapus_tampil_untuk_pemilik(): void
    {
        // Pasangan positif dari test di atas: tanpa ini, komponen yang menyembunyikan SEMUA tombol akan lolos.
        $vera = User::factory()->sales()->create();
        $milikVera = Contact::factory()->ownedBy($vera)->create();

        $this->actingAs($vera);
        $html = Blade::render(
            '<x-row-actions :show="\'/s\'" :edit="\'/e\'" :destroy="\'/d\'" :model="$m" />',
            ['m' => $milikVera],
        );

        $this->assertStringContainsString('href="/e"', $html);
        $this->assertStringContainsString('action="/d"', $html);
    }

    public function test_eloquent_mutator_email_dan_accessor_nama_tampilan(): void
    {
        $contact = Contact::factory()->company()->create([
            'name' => 'Budi', 'company_name' => 'PT Maju', 'email' => '  Budi@Contoh.TEST ',
        ]);

        $this->assertSame('budi@contoh.test', $contact->email);
        $this->assertSame('Budi (PT Maju)', $contact->display_name);
    }

    public function test_relasi_contact_ke_follow_up_melalui_lead(): void
    {
        $sales = User::factory()->sales()->create();
        $contact = Contact::factory()->ownedBy($sales)->create();
        $lead = Lead::factory()->forContact($contact)->create();
        FollowUp::factory()->count(2)->create(['lead_id' => $lead->id]);

        $this->assertCount(2, $contact->followUps);
    }
}
