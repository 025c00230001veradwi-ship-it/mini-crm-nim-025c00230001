<?php

namespace Tests\Feature;

use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\ContactService;
use App\Services\Crm\LeadPipelineService;
use App\Services\Crm\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Konsep: service layer, factory, Service Container. Referensi: 4, 15 (12.x), 13 (12.x), 16 (12.x). Kesesuaian dengan topik thin controller (29) belum dapat diverifikasi karena kode controller tidak dilampirkan.
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class ServiceLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_membuat_data_konsisten(): void
    {
        $lead = Lead::factory()->create()->fresh();

        $this->assertNotEmpty($lead->lead_code);
        $this->assertNotEmpty($lead->contact->contact_code);
        $this->assertSame('New', $lead->pipeline_status);
    }

    public function test_pipeline_won_menjadikan_kontak_customer_dan_lost_mengembalikannya(): void
    {
        $service = app(LeadPipelineService::class);
        $contact = Contact::factory()->create();
        $lead = Lead::factory()->forContact($contact)->create();

        $service->transition($lead, 'Won');
        $this->assertSame('Customer', $contact->fresh()->lifecycle_status);
        $this->assertNotNull($lead->fresh()->closed_at);

        $service->transition($lead->fresh(), 'Lost', 'Anggaran habis');
        $this->assertSame('Prospect', $contact->fresh()->lifecycle_status);
        $this->assertSame('Anggaran habis', $lead->fresh()->lost_reason);
    }

    public function test_kontak_tetap_customer_selama_ada_lead_won_lain(): void
    {
        $service = app(LeadPipelineService::class);
        $contact = Contact::factory()->create();
        $a = Lead::factory()->forContact($contact)->create();
        $b = Lead::factory()->forContact($contact)->create();

        $service->markAsWon($a);
        $service->markAsWon($b);
        $service->moveTo($a->fresh(), PipelineStatus::Contacted->value);

        $this->assertSame('Customer', $contact->fresh()->lifecycle_status);
        $this->assertNull($a->fresh()->closed_at);
    }

    public function test_perubahan_pemilik_kontak_diteruskan_ke_lead(): void
    {
        $admin = User::factory()->admin()->create();
        $new = User::factory()->sales()->create();
        $contact = Contact::factory()->create();
        $lead = Lead::factory()->forContact($contact)->create();

        app(ContactService::class)->update($admin, $contact, ['assigned_sales_id' => $new->id]);

        $this->assertSame($new->id, $lead->fresh()->assigned_sales_id);
    }

    public function test_sales_tidak_bisa_menugaskan_kontak_ke_orang_lain(): void
    {
        $sales = User::factory()->sales()->create();
        $other = User::factory()->sales()->create();

        $payload = app(ContactService::class)->scopePayload($sales, ['assigned_sales_id' => $other->id]);

        $this->assertSame($sales->id, $payload['assigned_sales_id']);
    }

    public function test_kontak_dengan_lead_tidak_bisa_dihapus(): void
    {
        $lead = Lead::factory()->create();

        $this->assertFalse(app(ContactService::class)->delete($lead->contact));
        $this->assertDatabaseHas('contacts', ['id' => $lead->contact_id]);
    }

    public function test_admin_tidak_boleh_menugaskan_lead_ke_sales_berbeda_dari_pemilik_kontak(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::factory()->create();
        $other = User::factory()->sales()->create();

        $this->expectException(ValidationException::class);

        app(LeadService::class)->resolvePayload($admin, ['contact_id' => $contact->id, 'assigned_sales_id' => $other->id]);
    }

    public function test_lead_admin_tanpa_sales_mengikuti_pemilik_kontak(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::factory()->create();

        $payload = app(LeadService::class)->resolvePayload($admin, ['contact_id' => $contact->id]);

        $this->assertSame($contact->assigned_sales_id, $payload['assigned_sales_id']);
    }
}
