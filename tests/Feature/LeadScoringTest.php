<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadScoring\RuleBasedLeadScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menguji Skor Lead berbasis aturan: penilai, penyimpanan hasil, hak akses, dan aturan lead tertutup. */
class LeadScoringTest extends TestCase
{
    use RefreshDatabase;

    private function sales(string $email = 'vera@test.id'): User
    {
        return User::forceCreate([
            'name' => 'Vera', 'email' => $email, 'password' => 'password',
            'role' => 'sales', 'account_status' => 'aktif',
        ]);
    }

    private function lead(User $sales, array $attributes = []): Lead
    {
        $contact = Contact::create([
            'name' => 'Budi Rahasia', 'contact_type' => 'Company', 'industry' => 'Retail',
            'source' => 'Website', 'assigned_sales_id' => $sales->id,
            'whatsapp' => '081234567890', 'email' => 'budi'.uniqid().'@test.id',
        ]);

        return Lead::create($attributes + [
            'contact_id' => $contact->id, 'lead_title' => 'Paket CRM', 'lead_source' => 'Referral',
            'estimated_value' => 20_000_000, 'priority' => 'High', 'assigned_sales_id' => $sales->id,
        ]);
    }

    public function test_penilai_aturan_menghasilkan_poin_valid_dan_konsisten(): void
    {
        $sales = $this->sales();
        $scorer = new RuleBasedLeadScorer;

        $strong = $scorer->score($this->lead($sales)->load('contact'));
        $weak = $scorer->score($this->lead($sales, ['priority' => 'Low', 'lead_source' => 'Cold call', 'estimated_value' => 0])->load('contact'));

        $this->assertGreaterThanOrEqual(1, $weak->points);
        $this->assertLessThanOrEqual(99, $strong->points);
        $this->assertGreaterThan($weak->points, $strong->points);
        $this->assertSame('rules-v1', $strong->version);
    }

    public function test_skor_disimpan_pada_lead(): void
    {
        $sales = $this->sales();
        $lead = $this->lead($sales);

        $this->actingAs($sales)->post(route('leads.score', $lead))->assertSessionHas('status');

        $lead->refresh();
        $this->assertNotNull($lead->lead_score);
        $this->assertSame('rules-v1', $lead->score_version);
        $this->assertNotNull($lead->scored_at);
    }

    public function test_fitur_nonaktif_tidak_menghitung_skor(): void
    {
        config(['leadscoring.enabled' => false]);
        $sales = $this->sales();
        $lead = $this->lead($sales);

        $this->actingAs($sales)->post(route('leads.score', $lead))->assertSessionHas('error');

        $this->assertNull($lead->fresh()->scored_at);
    }

    public function test_sales_tidak_bisa_menilai_lead_milik_sales_lain(): void
    {
        $lead = $this->lead($this->sales('owner@test.id'));

        $this->actingAs($this->sales('lain@test.id'))->post(route('leads.score', $lead))->assertForbidden();

        $this->assertNull($lead->fresh()->scored_at);
    }

    public function test_lead_yang_sudah_ditutup_tidak_dinilai(): void
    {
        $sales = $this->sales();
        $lead = $this->lead($sales);
        $lead->markAsWon();

        $this->actingAs($sales)->post(route('leads.score', $lead))->assertSessionHas('error');

        $this->assertNull($lead->fresh()->scored_at);
    }
}
