<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test aturan bisnis tambahan v3.2: penutupan lead, akun, validasi Sales, konsistensi, dan laporan.
 *
 * Konsep: aturan bisnis, otorisasi, validasi, laporan. Referensi: 5, 10 (12.x), 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class CrmRulesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, string $status = 'aktif'): User
    {
        return User::forceCreate([
            'name' => ucfirst($role).' '.$email, 'email' => $email, 'password' => 'password',
            'role' => $role, 'account_status' => $status,
        ]);
    }

    private function makeContact(?User $sales, ?string $email = null): Contact
    {
        return Contact::create([
            'name' => 'Budi Santoso', 'contact_type' => 'Individual', 'email' => $email,
            'assigned_sales_id' => $sales?->id,
        ]);
    }

    private function makeLead(Contact $contact, ?User $sales): Lead
    {
        return Lead::create([
            'contact_id' => $contact->id, 'lead_title' => 'Paket CRM',
            'estimated_value' => 1000000, 'assigned_sales_id' => $sales?->id,
        ]);
    }

    // --- Poin 3: membuka kembali lead yang sudah ditutup ---

    public function test_sales_tidak_bisa_membuka_kembali_lead_won(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $lead = $this->makeLead($this->makeContact($sales), $sales);
        $lead->markAsWon();

        $this->actingAs($sales)
            ->patch(route('leads.status', $lead), ['pipeline_status' => 'New'])
            ->assertSessionHas('error');

        $this->assertSame('Won', $lead->fresh()->pipeline_status);
    }

    public function test_admin_membuka_kembali_lead_won_mereset_penutupan_dan_customer(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'vera@test.id');
        $contact = $this->makeContact($sales);
        $lead = $this->makeLead($contact, $sales);
        $lead->markAsWon();

        $this->actingAs($admin)
            ->patch(route('leads.status', $lead), ['pipeline_status' => 'Contacted'])
            ->assertSessionHasNoErrors();

        $lead = $lead->fresh();
        $this->assertSame('Contacted', $lead->pipeline_status);
        $this->assertNull($lead->closed_at);
        $this->assertSame('Prospect', $contact->fresh()->lifecycle_status);
    }

    public function test_membuka_kembali_lead_lost_menghapus_alasan(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'vera@test.id');
        $lead = $this->makeLead($this->makeContact($sales), $sales);
        $lead->markAsLost('Anggaran belum tersedia');

        $this->actingAs($admin)->patch(route('leads.status', $lead), ['pipeline_status' => 'New']);

        $lead = $lead->fresh();
        $this->assertNull($lead->lost_reason);
        $this->assertNull($lead->closed_at);
    }

    public function test_customer_tetap_customer_jika_masih_punya_lead_won_lain(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'vera@test.id');
        $contact = $this->makeContact($sales);
        $first = $this->makeLead($contact, $sales);
        $second = $this->makeLead($contact, $sales);
        $first->markAsWon();
        $second->markAsWon();

        $this->actingAs($admin)->patch(route('leads.status', $first), ['pipeline_status' => 'Contacted']);

        $this->assertSame('Customer', $contact->fresh()->lifecycle_status);
    }

    public function test_memindahkan_tahap_lead_aktif_tidak_menurunkan_customer_manual(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $contact = $this->makeContact($sales);
        $contact->update(['lifecycle_status' => 'Customer']);
        $lead = $this->makeLead($contact, $sales);

        $this->actingAs($sales)->patch(route('leads.status', $lead), ['pipeline_status' => 'Contacted']);

        $this->assertSame('Customer', $contact->fresh()->lifecycle_status);
    }

    // --- Poin 4: Admin tidak boleh mengunci dirinya sendiri ---

    public function test_admin_tidak_bisa_menonaktifkan_atau_mengubah_role_akun_sendiri(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => 'Admin', 'email' => 'admin@test.id', 'role' => 'sales', 'account_status' => 'nonaktif',
        ])->assertSessionHasErrors(['role', 'account_status']);

        $admin = $admin->fresh();
        $this->assertSame('admin', $admin->role);
        $this->assertSame('aktif', $admin->account_status);
    }

    public function test_admin_tetap_bisa_mengubah_data_lain_pada_akun_sendiri(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => 'Admin Baru', 'email' => 'admin@test.id', 'role' => 'admin', 'account_status' => 'aktif',
        ])->assertRedirect(route('users.index'));

        $this->assertSame('Admin Baru', $admin->fresh()->name);
    }

    // --- Poin 5: penghapusan akun Sales ---

    public function test_akun_sales_yang_masih_memegang_data_tidak_bisa_dihapus(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'vera@test.id');
        $contact = $this->makeContact($sales);

        $this->actingAs($admin)->delete(route('users.destroy', $sales))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $sales->id]);
        $this->assertSame($sales->id, $contact->fresh()->assigned_sales_id);
    }

    public function test_akun_sales_tanpa_data_bisa_dihapus(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'kosong@test.id');

        $this->actingAs($admin)->delete(route('users.destroy', $sales))->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $sales->id]);
    }

    // --- Poin 6: assigned_sales_id hanya Sales aktif ---

    public function test_penugasan_hanya_boleh_ke_sales_aktif(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $inactive = $this->makeUser('sales', 'nonaktif@test.id', 'nonaktif');
        $active = $this->makeUser('sales', 'vera@test.id');
        $base = ['name' => 'Dedi', 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect'];

        $this->actingAs($admin)->post(route('contacts.store'), $base + ['assigned_sales_id' => $admin->id])
            ->assertSessionHasErrors('assigned_sales_id');
        $this->actingAs($admin)->post(route('contacts.store'), $base + ['assigned_sales_id' => $inactive->id])
            ->assertSessionHasErrors('assigned_sales_id');
        $this->actingAs($admin)->post(route('contacts.store'), $base + ['assigned_sales_id' => $active->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contacts', 1);
    }

    public function test_edit_data_lama_dengan_sales_yang_kini_nonaktif_tetap_bisa_disimpan(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'vera@test.id');
        $contact = $this->makeContact($sales);
        $sales->forceFill(['account_status' => 'nonaktif'])->save();

        $this->actingAs($admin)->put(route('contacts.update', $contact), [
            'name' => 'Nama Baru', 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect',
            'assigned_sales_id' => $sales->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $contact->fresh()->name);
    }

    // --- Poin 8: konsistensi Sales pada lead dan customer ---

    public function test_lead_buatan_admin_mengikuti_sales_pemilik_customer_jika_dikosongkan(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'vera@test.id');
        $contact = $this->makeContact($sales);

        $this->actingAs($admin)->post(route('leads.store'), [
            'contact_id' => $contact->id, 'lead_title' => 'Lead Baru',
            'estimated_value' => 500000, 'priority' => 'Medium',
        ])->assertSessionHasNoErrors();

        $this->assertSame($sales->id, Lead::first()->assigned_sales_id);
    }

    public function test_lead_dengan_sales_berbeda_dari_pemilik_customer_ditolak(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $vera = $this->makeUser('sales', 'vera@test.id');
        $rian = $this->makeUser('sales', 'rian@test.id');
        $contact = $this->makeContact($vera);

        $this->actingAs($admin)->post(route('leads.store'), [
            'contact_id' => $contact->id, 'lead_title' => 'Lead Baru', 'estimated_value' => 500000,
            'priority' => 'Medium', 'assigned_sales_id' => $rian->id,
        ])->assertSessionHasErrors('assigned_sales_id');

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_memindahkan_customer_ke_sales_lain_ikut_memindahkan_lead(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $vera = $this->makeUser('sales', 'vera@test.id');
        $rian = $this->makeUser('sales', 'rian@test.id');
        $contact = $this->makeContact($vera);
        $lead = $this->makeLead($contact, $vera);

        $this->actingAs($admin)->put(route('contacts.update', $contact), [
            'name' => $contact->name, 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect',
            'assigned_sales_id' => $rian->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($rian->id, $lead->fresh()->assigned_sales_id);
    }

    // --- Poin 7: laporan memakai tanggal penutupan untuk Won ---

    public function test_laporan_menghitung_won_berdasarkan_tanggal_penutupan(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $sales = $this->makeUser('sales', 'vera@test.id');
        $lead = $this->makeLead($this->makeContact($sales), $sales);

        // Lead dibuat dua bulan lalu, tetapi baru ditutup (Won) bulan ini.
        Lead::query()->whereKey($lead->id)->update(['created_at' => now()->subMonths(2)]);
        $lead->fresh()->markAsWon();

        $response = $this->actingAs($admin)->get(route('reports.index'))->assertOk();

        $this->assertSame(1, (int) $response->viewData('closedByStage')['Won']->total);

        $row = $response->viewData('bySales')->firstWhere('assigned_sales_id', $sales->id);
        $this->assertSame(1, (int) $row->won);
        $this->assertSame(0, (int) $row->total); // dibuat di luar periode
    }

    // --- Follow-up: hak akses ---

    public function test_sales_mencatat_follow_up_pada_lead_miliknya_saja(): void
    {
        $vera = $this->makeUser('sales', 'vera@test.id');
        $rian = $this->makeUser('sales', 'rian@test.id');
        $lead = $this->makeLead($this->makeContact($vera), $vera);
        $payload = [
            'activity_datetime' => now()->format('Y-m-d H:i'), 'channel' => 'Phone',
            'activity_summary' => 'Menghubungi pelanggan.',
        ];

        $this->actingAs($rian)->post(route('follow-ups.store', $lead), $payload)->assertForbidden();
        $this->assertDatabaseCount('follow_ups', 0);

        $this->actingAs($vera)->post(route('follow-ups.store', $lead), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('follow_ups', ['lead_id' => $lead->id, 'created_by' => $vera->id]);
    }
}
