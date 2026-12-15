<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sales hanya boleh melihat dan mengubah data miliknya; Admin melihat semua. */
class PrivacyScopingTest extends TestCase
{
    use RefreshDatabase;

    private User $vera;

    private User $rian;

    private Contact $veraContact;

    private Contact $rianContact;

    private Lead $veraLead;

    private Lead $rianLead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vera = User::factory()->sales()->create(['name' => 'Vera']);
        $this->rian = User::factory()->sales()->create(['name' => 'Rian']);

        $this->veraContact = Contact::factory()->ownedBy($this->vera)->create(['name' => 'Kontak Milik Vera']);
        $this->rianContact = Contact::factory()->ownedBy($this->rian)->create(['name' => 'Kontak Milik Rian']);

        $this->veraLead = Lead::factory()->forContact($this->veraContact)->create(['lead_title' => 'Lead Vera']);
        $this->rianLead = Lead::factory()->forContact($this->rianContact)->create(['lead_title' => 'Lead Rian']);
    }

    public function test_daftar_customer_hanya_memuat_milik_sendiri(): void
    {
        $this->actingAs($this->vera)->get(route('contacts.index'))
            ->assertOk()->assertSee('Kontak Milik Vera')->assertDontSee('Kontak Milik Rian');
    }

    public function test_daftar_lead_hanya_memuat_milik_sendiri(): void
    {
        $this->actingAs($this->vera)->get(route('leads.index'))
            ->assertOk()->assertSee('Lead Vera')->assertDontSee('Lead Rian');
    }

    public function test_pipeline_hanya_memuat_milik_sendiri(): void
    {
        $this->actingAs($this->vera)->get(route('leads.pipeline'))
            ->assertOk()->assertSee('Lead Vera')->assertDontSee('Lead Rian');
    }

    public function test_ekspor_csv_hanya_memuat_milik_sendiri(): void
    {
        $csv = $this->actingAs($this->vera)->get(route('contacts.export'))->assertOk()->streamedContent();

        $this->assertStringContainsString('Kontak Milik Vera', $csv);
        $this->assertStringNotContainsString('Kontak Milik Rian', $csv);
    }

    public function test_admin_melihat_semua_data(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('leads.index'))
            ->assertOk()->assertSee('Lead Vera')->assertSee('Lead Rian');
    }

    public function test_sales_tidak_bisa_mengakses_lead_atau_customer_orang_lain(): void
    {
        $this->actingAs($this->vera);

        $this->get(route('contacts.show', $this->rianContact))->assertForbidden();
        $this->get(route('contacts.edit', $this->rianContact))->assertForbidden();
        $this->delete(route('contacts.destroy', $this->rianContact))->assertForbidden();
        $this->get(route('leads.show', $this->rianLead))->assertForbidden();
        $this->patch(route('leads.status', $this->rianLead), ['pipeline_status' => 'Won'])->assertForbidden();

        $this->assertSame('New', $this->rianLead->fresh()->pipeline_status);
        $this->assertDatabaseHas('contacts', ['id' => $this->rianContact->id]);
    }

    public function test_sales_tidak_bisa_membuat_lead_untuk_customer_orang_lain(): void
    {
        $this->actingAs($this->vera)->post(route('leads.store'), [
            'contact_id' => $this->rianContact->id, 'lead_title' => 'Curang',
            'estimated_value' => 1000, 'priority' => 'Low',
        ])->assertForbidden();

        $this->assertDatabaseMissing('leads', ['lead_title' => 'Curang']);
    }

    public function test_sales_tidak_bisa_mengakses_follow_up_orang_lain(): void
    {
        $followUp = FollowUp::factory()->for($this->rianLead)->create();

        $this->actingAs($this->vera);

        $this->get(route('follow-ups.edit', $followUp))->assertForbidden();
        $this->put(route('follow-ups.update', $followUp), [
            'activity_datetime' => now()->toDateTimeString(), 'channel' => 'Phone', 'activity_summary' => 'x',
        ])->assertForbidden();
        $this->delete(route('follow-ups.destroy', $followUp))->assertForbidden();
        $this->post(route('follow-ups.store', $this->rianLead), [
            'activity_datetime' => now()->toDateTimeString(), 'channel' => 'Phone', 'activity_summary' => 'x',
        ])->assertForbidden();

        $this->assertDatabaseHas('follow_ups', ['id' => $followUp->id]);
    }

    public function test_daftar_follow_up_tidak_membocorkan_data_orang_lain(): void
    {
        FollowUp::factory()->for($this->veraLead)->create();
        FollowUp::factory()->for($this->rianLead)->create();

        // Judul lead tampil di daftar follow-up (lihat UiFeaturesTest), jadi dipakai sebagai penanda kepemilikan.
        // Versi lama memeriksa kata 'Vera', yang bisa saja berasal dari nama pengguna di layout, bukan dari data.
        $this->actingAs($this->vera)->get(route('follow-ups.index'))
            ->assertOk()->assertSee('Lead Vera')->assertDontSee('Lead Rian');
    }

    public function test_pengelolaan_pengguna_hanya_untuk_admin(): void
    {
        $this->actingAs($this->vera)->get(route('users.index'))->assertForbidden();
        $this->actingAs($this->vera)->get(route('admin.audit-logs.index'))->assertForbidden();
    }
}
