<?php

namespace Tests\Feature;

use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Keamanan data (CSV injection, mass assignment) dan aturan domain berbasis enum. */
class SecurityAndDomainTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        // account_status wajib eksplisit: nilai bawaan 'aktif' ada di database, bukan di objek model baru,
        // sehingga tanpa ini middleware akun-aktif dapat menganggap admin nonaktif (lihat UiFeaturesTest).
        return User::forceCreate([
            'name' => 'Admin', 'email' => 'admin@test.id', 'password' => 'password',
            'role' => 'admin', 'account_status' => 'aktif',
        ]);
    }

    public function test_sel_csv_berbahaya_diberi_penanda_apostrof(): void
    {
        $admin = $this->makeAdmin();
        Contact::create(['name' => '=HYPERLINK("http://contoh.test")', 'contact_type' => 'Individual']);

        $response = $this->actingAs($admin)->get(route('contacts.export'))->assertOk();

        $this->assertStringContainsString("'=HYPERLINK", $response->streamedContent());
    }

    public function test_status_pipeline_tidak_bisa_diisi_lewat_mass_assignment(): void
    {
        $admin = $this->makeAdmin();
        $contact = Contact::create(['name' => 'Budi', 'contact_type' => 'Individual']);

        // Mode ketat Eloquent (preventSilentlyDiscardingAttributes): mass-assignment ke
        // atribut non-fillable harus ditolak dengan exception, bukan dibuang diam-diam.
        $this->expectException(MassAssignmentException::class);

        Lead::create([
            'contact_id' => $contact->id, 'lead_title' => 'Paket', 'estimated_value' => 0,
            'pipeline_status' => 'Won', 'assigned_sales_id' => $admin->id,
        ]);
    }

    public function test_konstanta_model_bersumber_dari_enum(): void
    {
        $this->assertSame(PipelineStatus::values(), Lead::STAGES);
    }

    public function test_enum_membedakan_lead_aktif_dan_tertutup(): void
    {
        $this->assertTrue(PipelineStatus::Qualified->isActive());
        $this->assertFalse(PipelineStatus::Won->isActive());
        $this->assertFalse(PipelineStatus::Lost->isActive());
    }
}
