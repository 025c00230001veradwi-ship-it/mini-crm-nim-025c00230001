<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konsep: otorisasi, validasi, penghapusan aman, autentikasi. Referensi: 10 (12.x), 5, 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class Refactor3c3dTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_gagal_membuka_kembali_lead_yang_sudah_ditutup_dengan_pesan_admin(): void
    {
        $sales = User::factory()->sales()->create();
        $contact = Contact::factory()->create(['assigned_sales_id' => $sales->id]);
        $lead = Lead::factory()->forContact($contact)->create();
        $lead->markAsWon();

        $this->actingAs($sales)
            ->patch(route('leads.status', $lead), ['pipeline_status' => 'New'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertStringContainsString('hanya dapat dibuka kembali oleh Admin', (string) session('error'));
        $this->assertSame('Won', $lead->fresh()->pipeline_status);
    }

    public function test_admin_gagal_mengubah_role_dan_account_status_akun_sendiri(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('users.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => 'sales',
                'account_status' => 'nonaktif',
                'password' => '',
            ])
            ->assertSessionHasErrors(['role', 'account_status']);

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('aktif', $admin->fresh()->account_status);
    }

    public function test_admin_gagal_menghapus_user_yang_masih_memiliki_customer_atau_lead(): void
    {
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->sales()->create();
        Contact::factory()->create(['assigned_sales_id' => $sales->id]);

        $this->assertTrue($sales->hasAssignedRecords());

        $this->actingAs($admin)
            ->delete(route('users.destroy', $sales))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $sales->id]);
    }

    public function test_admin_update_user_tanpa_password_tetap_mempertahankan_password_lama_untuk_login(): void
    {
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->sales()->create(['password' => 'rahasia123']);

        $this->actingAs($admin)
            ->put(route('users.update', $sales), [
                'name' => 'Sales Diperbarui',
                'username' => $sales->username,
                'email' => $sales->email,
                'phone' => $sales->phone,
                'role' => 'sales',
                'account_status' => 'aktif',
                'password' => '',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Sales Diperbarui', $sales->fresh()->name);

        auth()->logout();
        $this->assertTrue(auth()->attempt([
            'email' => $sales->email,
            'password' => 'rahasia123',
        ]));
    }
}
