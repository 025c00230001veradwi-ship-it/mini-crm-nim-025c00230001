<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konsep: seeder dan observer model. Referensi: 13 (12.x), 9, 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_lead_di_berbagai_tahap_dan_kontak_won_menjadi_customer(): void
    {
        $this->seed(DemoDataSeeder::class);

        $stages = Lead::query()->pluck('pipeline_status')->unique()->sort()->values()->all();
        $this->assertSame(['Contacted', 'Lost', 'New', 'Qualified', 'Won'], $stages);

        // LeadObserver: setiap kontak yang punya lead Won berstatus Customer.
        $wonContactIds = Lead::where('pipeline_status', 'Won')->pluck('contact_id');
        $this->assertGreaterThan(0, $wonContactIds->count());
        $this->assertSame(0, Contact::whereIn('id', $wonContactIds)->where('lifecycle_status', '!=', 'Customer')->count());

        // Lead Lost menyimpan alasan sebagai riwayat.
        $this->assertSame(0, Lead::where('pipeline_status', 'Lost')->whereNull('lost_reason')->count());
    }
}
