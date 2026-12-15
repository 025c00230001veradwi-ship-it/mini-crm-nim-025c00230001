<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Otorisasi follow-up dicek di FormRequest (sebelum validasi) dan mengikuti kepemilikan lead. */
class FollowUpAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function followUpOf(User $owner): FollowUp
    {
        $lead = Lead::factory()->forContact(Contact::factory()->ownedBy($owner)->create())->create();

        return FollowUp::factory()->create(['lead_id' => $lead->id]);
    }

    public function test_sales_lain_dapat_403_walau_payload_tidak_valid(): void
    {
        $followUp = $this->followUpOf(User::factory()->sales()->create());

        // Payload kosong: bila otorisasi baru dicek setelah validasi, hasilnya 302 (bukan 403).
        $this->actingAs(User::factory()->sales()->create())
            ->put(route('follow-ups.update', $followUp), [])
            ->assertForbidden();
    }

    public function test_sales_lain_tidak_bisa_menambah_follow_up_pada_lead_orang_lain(): void
    {
        $lead = Lead::factory()->forContact(Contact::factory()->ownedBy(User::factory()->sales()->create())->create())->create();

        $this->actingAs(User::factory()->sales()->create())
            ->post(route('follow-ups.store', $lead), [])
            ->assertForbidden();

        $this->assertSame(0, FollowUp::count());
    }

    public function test_pemilik_dan_admin_boleh_menghapus(): void
    {
        $owner = User::factory()->sales()->create();
        $followUp = $this->followUpOf($owner);

        $this->actingAs($owner)->delete(route('follow-ups.destroy', $followUp))->assertRedirect();
        $this->assertModelMissing($followUp);

        $other = $this->followUpOf($owner);
        $this->actingAs(User::factory()->admin()->create())->delete(route('follow-ups.destroy', $other))->assertRedirect();
        $this->assertModelMissing($other);
    }
}
