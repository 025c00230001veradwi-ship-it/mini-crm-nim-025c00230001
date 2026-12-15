<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konsep: routing model, otorisasi 403, view. Referensi: 2, 3, 10 (12.x), 6.
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class ContactShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_kontak_menampilkan_perusahaan_dan_lead_terkait(): void
    {
        $sales = User::factory()->sales()->create();
        $contact = Contact::factory()->company()->ownedBy($sales)->create(['company_name' => 'PT Tampil Jaya']);
        $lead = Lead::factory()->forContact($contact)->create(['lead_title' => 'Paket Tahunan', 'assigned_sales_id' => $sales->id]);

        $this->actingAs($sales)->get(route('contacts.show', $contact))
            ->assertOk()
            ->assertSee('PT Tampil Jaya')
            ->assertSee($lead->lead_title);
    }

    public function test_sales_lain_tidak_boleh_melihat_kontak(): void
    {
        $contact = Contact::factory()->ownedBy(User::factory()->sales()->create())->create();

        $this->actingAs(User::factory()->sales()->create())->get(route('contacts.show', $contact))->assertForbidden();
    }
}
