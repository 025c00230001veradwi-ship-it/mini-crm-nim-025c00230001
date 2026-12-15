<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UmlAndPrototypeComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_dapat_login_memakai_username_dan_akun_nonaktif_ditolak(): void
    {
        $active = User::factory()->sales()->create([
            'username' => 'vera_crm',
            'email' => 'vera@crm.test',
            'password' => 'password123',
            'account_status' => AccountStatus::Active->value,
        ]);

        $this->post('/login', [
            'email' => 'vera_crm',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($active);

        $this->post('/logout');

        User::factory()->sales()->create([
            'username' => 'sales.nonaktif',
            'email' => 'nonaktif@crm.test',
            'password' => 'password123',
            'account_status' => AccountStatus::Inactive->value,
        ]);

        $this->post('/login', [
            'email' => 'sales.nonaktif',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_laporan_hanya_untuk_admin_dan_sales_ditolak(): void
    {
        $sales = User::factory()->sales()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($sales)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('reports.index'), false);

        $this->actingAs($sales)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($sales)->get(route('reports.export'))->assertForbidden();

        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.export'))->assertOk();
    }

    public function test_pengguna_login_dapat_mengubah_password_sendiri(): void
    {
        $user = User::factory()->sales()->create([
            'password' => 'password-lama',
        ]);

        $this->actingAs($user)->from(route('dashboard'))->put(route('password.update'), [
            'current_password' => 'password-lama',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('dashboard'));

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
    }

    public function test_pipeline_memuat_drag_and_drop_dan_filter_customer_lengkap(): void
    {
        $admin = User::factory()->admin()->create();
        $withLead = Contact::factory()->ownedBy($admin)->create(['name' => 'Punya Lead', 'email' => 'punya@crm.test']);
        $withoutLead = Contact::factory()->ownedBy($admin)->create(['name' => 'Tanpa Lead', 'email' => 'tanpa@crm.test']);
        Lead::factory()->forContact($withLead)->create(['lead_title' => 'Deal Aktif']);

        $this->actingAs($admin)->get(route('leads.pipeline'))
            ->assertOk()
            ->assertSee('data-pipeline-board', false)
            ->assertSee('draggable="true"', false)
            ->assertSee('lostReasonModal', false);

        $this->actingAs($admin)->get(route('contacts.index', ['has_lead' => 'ada', 'view' => 'grid', 'per_page' => 15]))
            ->assertOk()
            ->assertSee('Punya Lead')
            ->assertDontSee('Tanpa Lead');

        $this->actingAs($admin)->post(route('contacts.store'), [
            'name' => 'Duplikat Email',
            'contact_type' => 'Individual',
            'email' => 'PUNYA@CRM.TEST',
            'lifecycle_status' => 'Prospect',
        ])->assertSessionHasErrors('email');
    }
}
