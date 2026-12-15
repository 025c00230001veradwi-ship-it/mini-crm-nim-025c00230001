<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Tambah Lead sekaligus membuat kontak Prospect baru dalam satu transaksi.
 *
 * Konsep: validasi, transaksi database, Service Container (app(LeadService::class)). Referensi: 5, 4, 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class QuickCreateContactLeadTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'lead_title' => 'Pengadaan Server',
            'estimated_value' => 12_000_000,
            'priority' => 'High',
        ], $extra);
    }

    public function test_lead_dengan_kontak_baru_membuat_keduanya_sekaligus(): void
    {
        $sales = User::factory()->sales()->create();

        $this->actingAs($sales)->post(route('leads.store'), $this->payload([
            'new_contact_name' => 'Budi Santoso',
            'new_contact_company' => 'PT Maju Bersama',
            'new_contact_email' => 'budi@majubersama.test',
            'new_contact_phone' => '0812000111',
        ]))->assertRedirect();

        $contact = Contact::where('email', 'budi@majubersama.test')->firstOrFail();
        $lead = Lead::firstOrFail();

        $this->assertSame('Prospect', $contact->lifecycle_status);
        $this->assertSame('Company', $contact->contact_type);
        $this->assertSame($sales->id, $contact->assigned_sales_id);
        $this->assertSame($contact->id, $lead->contact_id);
        $this->assertSame($sales->id, $lead->assigned_sales_id);
        $this->assertSame('PT Maju Bersama', $contact->company_name);
    }

    public function test_harus_memilih_customer_atau_mengisi_nama_kontak_baru(): void
    {
        $this->actingAs(User::factory()->sales()->create())
            ->post(route('leads.store'), $this->payload())
            ->assertSessionHasErrors('contact_id');

        $this->assertSame(0, Lead::count());
    }

    public function test_tidak_boleh_memilih_customer_sekaligus_mengisi_kontak_baru(): void
    {
        $sales = User::factory()->sales()->create();
        $contact = Contact::factory()->ownedBy($sales)->create();

        $this->actingAs($sales)->post(route('leads.store'), $this->payload([
            'contact_id' => $contact->id,
            'new_contact_name' => 'Orang Lain',
        ]))->assertSessionHasErrors('new_contact_name');

        $this->assertSame(0, Lead::count());
    }

    public function test_email_kontak_baru_tidak_boleh_duplikat(): void
    {
        $sales = User::factory()->sales()->create();
        Contact::factory()->ownedBy($sales)->create(['email' => 'ada@contoh.test']);

        $this->actingAs($sales)->post(route('leads.store'), $this->payload([
            'new_contact_name' => 'Duplikat',
            'new_contact_email' => 'ada@contoh.test',
        ]))->assertSessionHasErrors('new_contact_email');
    }

    public function test_kegagalan_membuat_lead_membatalkan_kontak_baru(): void
    {
        $sales = User::factory()->sales()->create();
        Lead::creating(function () {
            throw new RuntimeException('simulasi galat saat menyimpan lead');
        });

        try {
            app(LeadService::class)->create($sales, $this->payload([
                'new_contact_name' => 'Calon Yatim',
                'new_contact_company' => 'PT Rollback',
            ]));
            $this->fail('Pengecualian seharusnya diteruskan.');
        } catch (RuntimeException) {
            // diharapkan
        }

        $this->assertSame(0, Contact::count(), 'Tidak boleh ada kontak yatim setelah rollback.');
        $this->assertSame(0, Lead::count());
        $this->assertDatabaseMissing('contacts', ['company_name' => 'PT Rollback']);
    }

    public function test_admin_menentukan_sales_pemilik_kontak_baru(): void
    {
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->sales()->create();

        $this->actingAs($admin)->post(route('leads.store'), $this->payload([
            'new_contact_name' => 'Kontak Admin',
            'assigned_sales_id' => $sales->id,
        ]))->assertRedirect();

        $this->assertSame($sales->id, Contact::firstOrFail()->assigned_sales_id);
        $this->assertSame($sales->id, Lead::firstOrFail()->assigned_sales_id);
    }

    public function test_ubah_lead_tetap_wajib_memilih_customer(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = Lead::factory()->forContact(Contact::factory()->ownedBy($sales)->create())->create();

        $this->actingAs($sales)->put(route('leads.update', $lead), $this->payload())
            ->assertSessionHasErrors('contact_id');
    }
}
