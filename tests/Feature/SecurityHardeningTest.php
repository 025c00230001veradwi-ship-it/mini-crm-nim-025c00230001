<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konsep: middleware header keamanan, CSP, HSTS, halaman galat kustom, autentikasi. Referensi: 11 (12.x), 7, 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_terpasang_pada_halaman_terautentikasi(): void
    {
        $this->actingAs(User::factory()->sales()->create())->get('/dashboard')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');
    }

    public function test_header_keamanan_terpasang_pada_halaman_publik(): void
    {
        $this->get('/login')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_csp_membatasi_sumber_dan_melarang_framing(): void
    {
        $csp = (string) $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $csp);
    }

    public function test_script_src_tidak_lagi_mengizinkan_unsafe_inline(): void
    {
        $csp = (string) $this->get('/login')->headers->get('Content-Security-Policy');
        preg_match('/script-src[^;]*/', $csp, $match);

        $this->assertNotEmpty($match);
        $this->assertStringNotContainsString("'unsafe-inline'", $match[0]);
        $this->assertStringNotContainsString("'unsafe-eval'", $match[0]);
    }

    public function test_layout_crm_tidak_memuat_skrip_atau_handler_inline(): void
    {
        $user = User::factory()->sales()->create();
        $contact = Contact::factory()->ownedBy($user)->create();
        $lead = Lead::factory()->forContact($contact)->create();
        FollowUp::factory()->for($lead)->create(['created_by' => $user->id]);

        foreach (['/dashboard', '/contacts', '/leads', '/follow-ups'] as $url) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)(?![^>]*type="application\/json")[^>]*>/i', $html, "Skrip inline pada {$url}");
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|submit|input|load)\s*=/i', $html, "Handler inline pada {$url}");
        }
    }

    public function test_hsts_hanya_dikirim_lewat_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_halaman_404_kustom_tidak_membocorkan_detail_internal(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertDontSee('vendor/laravel');
    }

    public function test_halaman_403_kustom_ditampilkan(): void
    {
        $sales = User::factory()->sales()->create();

        $this->actingAs($sales)->get(route('users.index'))->assertForbidden()->assertSee('Akses ditolak');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/audit-logs')->assertRedirect('/login');
    }
}
