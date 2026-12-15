<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aksi sensitif dibatasi 60 permintaan per menit per pengguna (limiter 'crm-actions'). */
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const BATAS = 60;

    private function leadMilik(User $sales): Lead
    {
        return Lead::factory()->forContact(Contact::factory()->ownedBy($sales)->create())->create();
    }

    private function ubahStatus(Lead $lead)
    {
        return $this->patch(route('leads.status', $lead), ['pipeline_status' => 'Contacted']);
    }

    public function test_ubah_status_lead_dibatasi_60_per_menit(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = $this->leadMilik($sales);

        $this->actingAs($sales);

        for ($i = 0; $i < self::BATAS; $i++) {
            $this->ubahStatus($lead)->assertRedirect();
        }

        $this->ubahStatus($lead)->assertStatus(429);
    }

    public function test_batas_dihitung_per_pengguna_bukan_global(): void
    {
        $a = User::factory()->sales()->create();
        $b = User::factory()->sales()->create();
        $leadA = $this->leadMilik($a);
        $leadB = $this->leadMilik($b);

        $this->actingAs($a);
        for ($i = 0; $i < self::BATAS; $i++) {
            $this->ubahStatus($leadA);
        }
        // Pengguna A benar-benar sudah terkena batas...
        $this->ubahStatus($leadA)->assertStatus(429);

        // ...sedangkan pengguna B tidak ikut terblokir.
        $this->actingAs($b);
        $this->ubahStatus($leadB)->assertRedirect();
    }

    public function test_respons_429_memakai_halaman_galat_kustom(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = $this->leadMilik($sales);

        $this->actingAs($sales);
        for ($i = 0; $i < self::BATAS; $i++) {
            $this->ubahStatus($lead);
        }

        $this->ubahStatus($lead)
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan');
    }

    public function test_ekspor_csv_ikut_dibatasi(): void
    {
        $sales = User::factory()->sales()->create();

        $this->actingAs($sales);
        for ($i = 0; $i < self::BATAS; $i++) {
            $this->get(route('contacts.export'))->assertOk();
        }

        $this->get(route('contacts.export'))->assertStatus(429);
    }
}
