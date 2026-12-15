<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menguji kelengkapan grafik (dashboard, laporan) dan perbaikan responsivitas sesuai briefing Mini CRM. */
class GrafikResponsifTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::forceCreate([
            'name' => ucfirst($role), 'email' => $email, 'password' => 'password',
            'role' => $role, 'account_status' => 'aktif',
        ]);
    }

    public function test_dashboard_memuat_semua_kanvas_grafik_dan_data_json(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('trendChart', false)
            ->assertSee('pipelineChart', false)
            ->assertSee('channelChart', false)
            ->assertSee('"pipeline"', false)
            ->assertSee('"channels"', false)
            ->assertSee('page-head-actions', false);
    }

    public function test_laporan_memuat_grafik_tabel_responsif_dan_tombol_ekspor(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');

        $this->actingAs($admin)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('repStageChart', false)
            ->assertSee('repSalesChart', false)
            ->assertSee('report-data', false)
            ->assertSee('table-responsive', false)
            ->assertSee(route('reports.export'), false);
    }

    public function test_ekspor_laporan_mengunduh_csv(): void
    {
        $admin = $this->makeUser('admin', 'admin@test.id');

        $response = $this->actingAs($admin)->get(route('reports.export'))->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Laporan Penjualan', $response->streamedContent());
    }

    public function test_ekspor_laporan_wajib_login(): void
    {
        $this->get(route('reports.export'))->assertRedirect(route('login'));
    }

    public function test_skrip_dashboard_mengimpor_chartjs_langsung_bukan_lewat_window(): void
    {
        $js = file_get_contents(resource_path('js/crm-dashboard.js'));

        // Regresi: window.Chart belum ada saat modul ini dievaluasi, sehingga grafik dulu tidak tampil.
        $this->assertStringContainsString("from 'chart.js'", $js);
        $this->assertStringNotContainsString('window.Chart', $js);
        $this->assertStringContainsString("import './crm-report';", file_get_contents(resource_path('js/crm.js')));
    }
}
