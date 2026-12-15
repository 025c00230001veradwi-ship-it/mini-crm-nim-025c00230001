<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use App\Services\Crm\ContactListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konsep: validasi FormRequest dan query listing. Referensi: 5, 9, 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class ContactSegmentTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Customer Uji', 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect',
        ], $extra);
    }

    public function test_segmen_hanya_menerima_regular_prioritas_vip(): void
    {
        $sales = User::factory()->sales()->create();

        foreach (['Regular', 'Prioritas', 'VIP'] as $segment) {
            $this->actingAs($sales)->post(route('contacts.store'), $this->payload(['segment' => $segment]))
                ->assertSessionHasNoErrors();
        }

        $this->actingAs($sales)->post(route('contacts.store'), $this->payload(['segment' => 'Gadungan']))
            ->assertSessionHasErrors('segment');
    }

    public function test_segmen_lama_tetap_bisa_dipertahankan_saat_edit(): void
    {
        $sales = User::factory()->sales()->create();
        $contact = Contact::factory()->ownedBy($sales)->create(['segment' => 'Enterprise']);

        $this->actingAs($sales)->put(route('contacts.update', $contact), $this->payload(['segment' => 'Enterprise']))
            ->assertSessionHasNoErrors();
    }

    public function test_statistik_menghitung_vip_hanya_milik_pengguna(): void
    {
        $sales = User::factory()->sales()->create();
        $other = User::factory()->sales()->create();
        Contact::factory()->ownedBy($sales)->count(2)->create(['segment' => 'VIP']);
        Contact::factory()->ownedBy($sales)->create(['segment' => 'Regular']);
        Contact::factory()->ownedBy($other)->create(['segment' => 'VIP']);

        $stats = (new ContactListing)->stats($sales);

        $this->assertSame(3, $stats['total']);
        $this->assertSame(2, $stats['vip']);
    }

    public function test_pilihan_filter_segmen_selalu_lengkap(): void
    {
        $sales = User::factory()->sales()->create();

        $options = (new ContactListing)->options($sales);

        $this->assertEqualsCanonicalizing(['Regular', 'Prioritas', 'VIP'], $options['segment']->all());
    }
}
