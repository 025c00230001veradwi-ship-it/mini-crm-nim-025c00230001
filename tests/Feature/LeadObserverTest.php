<?php

namespace Tests\Feature;

use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Konversi otomatis (Slide 3): lead Won mengubah contacts.lifecycle_status menjadi Customer. */
class LeadObserverTest extends TestCase
{
    use RefreshDatabase;

    private function prospectWithLead(User $sales, PipelineStatus $stage = PipelineStatus::Qualified): Lead
    {
        $contact = Contact::factory()->ownedBy($sales)->create(['lifecycle_status' => 'Prospect']);

        return Lead::factory()->forContact($contact)->stage($stage)->create();
    }

    public function test_lead_menjadi_won_otomatis_mengubah_kontak_menjadi_customer(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = $this->prospectWithLead($sales);

        $this->actingAs($sales)->patch(route('leads.status', $lead), ['pipeline_status' => 'Won'])->assertRedirect();

        $this->assertSame('Won', $lead->fresh()->pipeline_status);
        $this->assertNotNull($lead->fresh()->closed_at);
        $this->assertSame('Customer', $lead->contact->fresh()->lifecycle_status);
    }

    public function test_lead_lost_tidak_mengubah_kontak_dan_riwayat_tetap_tersimpan(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = $this->prospectWithLead($sales);

        $this->actingAs($sales)->patch(route('leads.status', $lead), ['pipeline_status' => 'Lost', 'lost_reason' => 'Harga terlalu tinggi'])->assertRedirect();

        $this->assertSame('Lost', $lead->fresh()->pipeline_status);
        $this->assertSame('Harga terlalu tinggi', $lead->fresh()->lost_reason);
        $this->assertSame('Prospect', $lead->contact->fresh()->lifecycle_status);
    }

    public function test_won_dibatalkan_mengembalikan_prospect_bila_tidak_ada_lead_won_lain(): void
    {
        $lead = $this->prospectWithLead(User::factory()->sales()->create());
        $lead->markAsWon();
        $this->assertSame('Customer', $lead->contact->fresh()->lifecycle_status);

        $lead->moveTo('Contacted');

        $this->assertSame('Prospect', $lead->contact->fresh()->lifecycle_status);
    }

    public function test_kontak_tetap_customer_selama_masih_punya_lead_won_lain(): void
    {
        $sales = User::factory()->sales()->create();
        $first = $this->prospectWithLead($sales);
        $second = Lead::factory()->forContact($first->contact)->stage(PipelineStatus::Qualified)->create();
        $first->markAsWon();
        $second->markAsWon();

        $first->moveTo('Contacted');

        $this->assertSame('Customer', $first->contact->fresh()->lifecycle_status);
    }
}
