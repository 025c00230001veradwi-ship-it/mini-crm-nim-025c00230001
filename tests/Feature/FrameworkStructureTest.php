<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\ContactService;
use App\Services\Crm\LeadPipelineService;
use App\Services\Crm\LeadService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Bukti struktur framework yang sebelumnya "saya tidak tahu" pada dokumen:
 * service container, rute -> controller, middleware limiter, dan proteksi mass assignment pada model.
 * Test ini TIDAK memakai database; semuanya memeriksa konfigurasi aplikasi apa adanya.
 */
class FrameworkStructureTest extends TestCase
{
    public function test_service_crm_dapat_di_resolve_dari_service_container(): void
    {
        foreach ([LeadService::class, LeadPipelineService::class, ContactService::class] as $kelas) {
            $this->assertInstanceOf($kelas, app($kelas));
        }
    }

    public function test_rute_utama_dilayani_oleh_controller_yang_ada(): void
    {
        $nama = [
            'contacts.index', 'contacts.export', 'leads.index', 'leads.status',
            'follow-ups.index', 'users.index', 'admin.audit-logs.index', 'reports.index',
        ];

        foreach ($nama as $n) {
            $rute = Route::getRoutes()->getByName($n);
            $this->assertNotNull($rute, "Rute {$n} harus terdaftar.");

            $aksi = $rute->getActionName();
            $this->assertNotSame('Closure', $aksi, "Rute {$n} seharusnya dilayani controller, bukan closure.");
            $this->assertTrue(class_exists(Str::before($aksi, '@')), "Kelas controller untuk {$n} ({$aksi}) tidak ditemukan.");
        }
    }

    public function test_rute_sensitif_memakai_limiter_crm_actions(): void
    {
        foreach (['leads.status', 'contacts.export'] as $n) {
            $middleware = implode(' | ', array_map('strval', Route::getRoutes()->getByName($n)->gatherMiddleware()));

            $this->assertStringContainsString('crm-actions', $middleware, "Rute {$n} harus memakai limiter crm-actions.");
        }
    }

    public function test_pipeline_status_dilindungi_dari_mass_assignment_pada_model(): void
    {
        $lead = new Lead;

        $this->assertFalse($lead->isFillable('pipeline_status'));
        $this->assertTrue($lead->isFillable('lead_title'));
    }

    public function test_kata_sandi_pengguna_disembunyikan_saat_serialisasi(): void
    {
        $user = new User(['name' => 'Uji', 'email' => 'uji@test.id']);
        $user->password = 'rahasia-123';

        $this->assertArrayNotHasKey('password', $user->toArray());
    }
}
