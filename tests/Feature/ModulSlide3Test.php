<?php

namespace Tests\Feature;

use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan data modul dosen (Slide 2 dan 3).
 *
 * Konsep: Eloquent observer/relasi, otorisasi 403, validasi, view data. Referensi: 9, 10 (12.x), 5, 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class ModulSlide3Test extends TestCase
{
    use RefreshDatabase;

    private function lead(User $sales, PipelineStatus $stage): Lead
    {
        $contact = Contact::factory()->ownedBy($sales)->create();

        return Lead::factory()->forContact($contact)->stage($stage)->create();
    }

    public function test_lead_lost_tidak_dapat_dihapus_oleh_sales_maupun_admin(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = $this->lead($sales, PipelineStatus::Lost);

        $this->actingAs($sales)->delete(route('leads.destroy', $lead))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->delete(route('leads.destroy', $lead))->assertForbidden();

        $this->assertDatabaseHas('leads', ['id' => $lead->id]);
    }

    public function test_kontak_dengan_lead_won_tidak_bisa_diubah_menjadi_prospect(): void
    {
        $sales = User::factory()->sales()->create();
        $contact = $this->lead($sales, PipelineStatus::Won)->contact;

        $this->actingAs($sales)->put(route('contacts.update', $contact), [
            'name' => $contact->name, 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect',
        ])->assertSessionHasErrors('lifecycle_status');

        $this->assertSame('Customer', $contact->fresh()->lifecycle_status);
    }

    public function test_memindahkan_lead_won_ke_kontak_lain_menyinkronkan_kedua_kontak(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = $this->lead($sales, PipelineStatus::Won);
        $old = $lead->contact;
        $new = Contact::factory()->ownedBy($sales)->create();

        $lead->update(['contact_id' => $new->id]);

        $this->assertSame('Prospect', $old->fresh()->lifecycle_status);
        $this->assertSame('Customer', $new->fresh()->lifecycle_status);
    }

    public function test_dashboard_menampilkan_total_customer_total_lead_dan_deal_won(): void
    {
        $sales = User::factory()->sales()->create();
        $this->lead($sales, PipelineStatus::Won);
        $this->lead($sales, PipelineStatus::New);

        $this->actingAs($sales)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(['Total Customer', 'Total Lead', 'Deal Won'])
            ->assertViewHas('stats', fn (array $s) => $s['totalCustomers'] === 1 && $s['totalLeads'] === 2 && $s['wonCount'] === 1);
    }
}
