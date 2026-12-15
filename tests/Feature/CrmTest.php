<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konsep: autentikasi, middleware akun aktif, ekspor CSV, otorisasi. Referensi: 11 (12.x), 10 (12.x), 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class CrmTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, string $status = 'aktif'): User
    {
        return User::forceCreate([
            'name' => ucfirst($role), 'email' => $email, 'password' => 'password',
            'role' => $role, 'account_status' => $status,
        ]);
    }

    private function makeContact(User $sales): Contact
    {
        return Contact::create([
            'name' => 'Budi Santoso', 'contact_type' => 'Individual', 'assigned_sales_id' => $sales->id,
        ]);
    }

    // --- Hak akses data ---

    public function test_sales_tidak_bisa_melihat_customer_milik_sales_lain(): void
    {
        $vera = $this->makeUser('sales', 'vera@test.id');
        $rian = $this->makeUser('sales', 'rian@test.id');

        $this->actingAs($vera)->get(route('contacts.show', $this->makeContact($rian)))->assertForbidden();
    }

    public function test_admin_bisa_melihat_semua_customer(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $contact = $this->makeContact($this->makeUser('sales', 'rian@test.id'));

        $this->actingAs($admin)->get(route('contacts.show', $contact))->assertOk();
    }

    // --- Alur pipeline (Slide 3 dan Slide 4) ---

    public function test_lead_won_mengubah_kontak_menjadi_customer(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $contact = $this->makeContact($sales);
        $lead = Lead::create([
            'contact_id' => $contact->id, 'lead_title' => 'Paket CRM',
            'estimated_value' => 1000000, 'assigned_sales_id' => $sales->id,
        ]);

        $this->actingAs($sales)
            ->patch(route('leads.status', $lead), ['pipeline_status' => 'Won'])
            ->assertRedirect();

        $this->assertSame('Won', $lead->fresh()->pipeline_status);
        $this->assertSame('Customer', $contact->fresh()->lifecycle_status);
    }

    public function test_lead_lost_wajib_menyertakan_alasan(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $lead = Lead::create([
            'contact_id' => $this->makeContact($sales)->id, 'lead_title' => 'Paket CRM',
            'estimated_value' => 0, 'assigned_sales_id' => $sales->id,
        ]);

        $this->actingAs($sales)
            ->patch(route('leads.status', $lead), ['pipeline_status' => 'Lost'])
            ->assertSessionHasErrors('lost_reason');
    }

    // --- Akun dan autentikasi (Slide 2 dan Slide 3) ---

    public function test_sales_tidak_bisa_mengelola_akun_pengguna(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');

        $this->actingAs($sales)->get(route('users.index'))->assertForbidden();
        $this->actingAs($sales)->post(route('users.store'), [])->assertForbidden();
    }

    public function test_admin_dapat_membuat_akun_sales(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Dina', 'username' => 'dina', 'email' => 'dina@test.id',
            'role' => 'sales', 'account_status' => 'aktif', 'password' => 'rahasia123',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['email' => 'dina@test.id', 'role' => 'sales']);
    }

    public function test_registrasi_publik_tidak_tersedia(): void
    {
        $this->post('/register', [
            'name' => 'Orang Asing', 'email' => 'asing@test.id',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'asing@test.id']);
    }

    public function test_akun_nonaktif_dikeluarkan_dari_aplikasi(): void
    {
        $sales = $this->makeUser('sales', 'nonaktif@test.id', 'nonaktif');

        $this->actingAs($sales)->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_mencatat_waktu_login_terakhir(): void
    {
        $sales = $this->makeUser('sales', 'vera@test.id');
        $this->assertNull($sales->last_login_at);

        $this->post('/login', ['email' => 'vera@test.id', 'password' => 'password'])->assertRedirect();

        $this->assertNotNull($sales->fresh()->last_login_at);
    }

    // --- Ekspor (contoh customers-*.csv) ---

    public function test_ekspor_csv_memakai_bom_dan_header_contoh(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');
        $this->makeContact($admin);

        $response = $this->actingAs($admin)->get(route('contacts.export'));

        $response->assertOk();
        $this->assertStringStartsWith("\xEF\xBB\xBF".'Kode;Nama;Tipe', $response->streamedContent());
    }
}
