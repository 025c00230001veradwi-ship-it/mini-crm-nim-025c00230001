<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji filter, tab, dashboard, dan reminder yang ditambahkan pada pembaruan tampilan.
 *
 * Konsep: view/Blade, filter, otorisasi data per pemilik, ekspor CSV. Referensi: 6, 7, 9, 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class UiFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        // account_status wajib diisi eksplisit: nilai bawaan 'aktif' ada di database, bukan di objek model
        // yang baru dibuat, sehingga middleware EnsureAccountIsActive menganggap akunnya nonaktif.
        return User::forceCreate([
            'name' => ucfirst($role), 'email' => $email, 'password' => 'password',
            'role' => $role, 'account_status' => 'aktif',
        ]);
    }

    private function makeLead(User $sales, string $contactName, string $title, array $contactExtra = [], array $leadExtra = []): Lead
    {
        $contact = Contact::create([
            'name' => $contactName, 'contact_type' => 'Individual', 'assigned_sales_id' => $sales->id, ...$contactExtra,
        ]);

        return Lead::create([
            'contact_id' => $contact->id, 'lead_title' => $title, 'estimated_value' => 1000000,
            'assigned_sales_id' => $sales->id, ...$leadExtra,
        ]);
    }

    public function test_filter_status_customer_hanya_menampilkan_customer(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        Contact::create(['name' => 'Pelanggan Setia', 'contact_type' => 'Individual', 'lifecycle_status' => 'Customer', 'assigned_sales_id' => $sales->id]);
        Contact::create(['name' => 'Calon Baru', 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect', 'assigned_sales_id' => $sales->id]);

        $this->actingAs($sales)->get(route('contacts.index', ['status' => 'Customer']))
            ->assertOk()->assertSee('Pelanggan Setia')->assertDontSee('Calon Baru');
    }

    public function test_filter_customer_tetap_menghormati_kepemilikan_data(): void
    {
        $vera = $this->makeUser('sales', 'vera@test.id');
        $rian = $this->makeUser('sales', 'rian@test.id');
        Contact::create(['name' => 'Milik Rian', 'contact_type' => 'Individual', 'assigned_sales_id' => $rian->id]);

        $this->actingAs($vera)->get(route('contacts.index', ['search' => 'Rian']))
            ->assertOk()->assertDontSee('Milik Rian');
    }

    public function test_parameter_array_pada_filter_tidak_membuat_error(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');

        $this->actingAs($sales)->get('/contacts?status[]=Customer&sort[]=nama&from[]=x')->assertOk();
        $this->actingAs($sales)->get('/leads?stage[]=Won&search[]=x')->assertOk();
        $this->actingAs($sales)->get('/follow-ups?tab[]=today&channel[]=Email')->assertOk();
    }

    public function test_ekspor_mengikuti_filter_yang_aktif(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        Contact::create(['name' => 'Pelanggan Setia', 'contact_type' => 'Individual', 'lifecycle_status' => 'Customer']);
        Contact::create(['name' => 'Calon Baru', 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect']);

        $csv = $this->actingAs($admin)->get(route('contacts.export', ['status' => 'Customer']))->streamedContent();

        $this->assertStringContainsString('Pelanggan Setia', $csv);
        $this->assertStringNotContainsString('Calon Baru', $csv);
    }

    public function test_pencarian_lead_mencocokkan_nama_kontak(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $this->makeLead($sales, 'Tanti Wijaya', 'Paket Alpha');
        $this->makeLead($sales, 'Umar Hakim', 'Paket Beta');

        $this->actingAs($sales)->get(route('leads.index', ['search' => 'Tanti']))
            ->assertOk()->assertSee('Paket Alpha')->assertDontSee('Paket Beta');
    }

    public function test_tab_follow_up_terlambat_memisahkan_jadwal(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $late = $this->makeLead($sales, 'Kontak Telat', 'Lead Telat');
        $soon = $this->makeLead($sales, 'Kontak Nanti', 'Lead Nanti');

        FollowUp::create(['lead_id' => $late->id, 'activity_datetime' => now()->subDays(5), 'channel' => 'Phone',
            'activity_summary' => 'Telepon awal', 'next_followup_at' => now()->subDays(2)]);
        FollowUp::create(['lead_id' => $soon->id, 'activity_datetime' => now()->subDay(), 'channel' => 'Email',
            'activity_summary' => 'Kirim email', 'next_followup_at' => now()->addDays(3)]);

        $this->actingAs($sales)->get(route('follow-ups.index', ['tab' => 'overdue']))
            ->assertOk()->assertSee('Lead Telat')->assertDontSee('Lead Nanti');

        $this->actingAs($sales)->get(route('follow-ups.index', ['tab' => 'upcoming']))
            ->assertOk()->assertSee('Lead Nanti')->assertDontSee('Lead Telat');
    }

    public function test_tab_tidak_valid_kembali_ke_semua(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $lead = $this->makeLead($sales, 'Kontak Satu', 'Lead Satu');
        FollowUp::create(['lead_id' => $lead->id, 'activity_datetime' => now(), 'channel' => 'Phone', 'activity_summary' => 'Catatan']);

        $this->actingAs($sales)->get(route('follow-ups.index', ['tab' => 'ngawur']))
            ->assertOk()->assertSee('Lead Satu');
    }

    public function test_dashboard_menampilkan_grafik_dan_angka_milik_sendiri(): void
    {
        $vera = $this->makeUser('sales', 'vera@test.id');
        $rian = $this->makeUser('sales', 'rian@test.id');
        $this->makeLead($vera, 'Kontak Vera', 'Lead Milik Vera', [], ['lead_source' => 'Website']);
        $this->makeLead($rian, 'Kontak Rian', 'Lead Milik Rian');

        $this->actingAs($vera)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('trendChart', false)
            ->assertSee('Lead Milik Vera')
            ->assertDontSee('Lead Milik Rian');
    }

    public function test_dashboard_tidak_error_tanpa_data(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Belum ada lead');
    }

    public function test_lonceng_reminder_menghitung_follow_up_terlambat(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $lead = $this->makeLead($sales, 'Kontak Reminder', 'Lead Reminder');
        FollowUp::create(['lead_id' => $lead->id, 'activity_datetime' => now()->subDays(4), 'channel' => 'Phone',
            'activity_summary' => 'Awal', 'next_action' => 'Kirim penawaran', 'next_followup_at' => now()->subDay()]);

        $this->actingAs($sales)->get(route('contacts.index'))
            ->assertOk()->assertSee('Kirim penawaran')->assertSee('terlambat');
    }

    public function test_reminder_mengabaikan_lead_yang_sudah_ditutup(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $lead = $this->makeLead($sales, 'Kontak Tutup', 'Lead Tutup');
        FollowUp::create(['lead_id' => $lead->id, 'activity_datetime' => now()->subDays(4), 'channel' => 'Phone',
            'activity_summary' => 'Awal', 'next_action' => 'Aksi Basi', 'next_followup_at' => now()->subDay()]);
        $lead->markAsLost('Harga tidak cocok');

        $this->actingAs($sales)->get(route('contacts.index'))->assertOk()->assertDontSee('Aksi Basi');
    }
}
