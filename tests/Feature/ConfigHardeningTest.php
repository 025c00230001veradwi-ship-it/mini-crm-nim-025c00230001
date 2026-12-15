<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

/** Pemeriksaan akhir konfigurasi Laravel 13 (daftar periksa keabsahan proyek). */
class ConfigHardeningTest extends TestCase
{
    public function test_cache_tidak_boleh_mendeserialisasi_kelas_php(): void
    {
        $this->assertFalse(config('cache.serializable_classes'));
    }

    public function test_session_memakai_serialisasi_json(): void
    {
        $this->assertSame('json', config('session.serialization'));
    }

    public function test_tidak_ada_pengecualian_csrf_longgar(): void
    {
        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertIsString($bootstrap, 'bootstrap/app.php harus dapat dibaca.');

        $this->assertStringNotContainsString("'api/*'", str_replace('$request->is(\'api/*\')', '', $bootstrap));
        $this->assertDoesNotMatchRegularExpression('/(preventRequestForgery|validateCsrfTokens)\s*\([^)]*except/s', $bootstrap);
    }

    public function test_eloquent_mode_ketat_aktif_di_luar_produksi(): void
    {
        // Mode ketat hanya diwajibkan di luar produksi; pastikan test ini memang berjalan di lingkungan non-produksi.
        $this->assertFalse($this->app->isProduction());

        $this->assertTrue(Model::preventsLazyLoading());
        $this->assertTrue(Model::preventsSilentlyDiscardingAttributes());
    }

    public function test_view_tidak_merender_input_pengguna_tanpa_escape(): void
    {
        $ditemukan = [];
        $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($iter as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')
                && str_contains((string) file_get_contents($file->getPathname()), '{!!')) {
                $ditemukan[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $ditemukan, 'Blade {!! !!} ditemukan pada: '.implode(', ', $ditemukan).'. Gunakan {{ }} agar ter-escape.');
    }
}
