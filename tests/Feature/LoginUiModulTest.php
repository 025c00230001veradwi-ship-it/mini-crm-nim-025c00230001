<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginUiModulTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_memuat_semua_elemen_sesuai_modul(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Mini CRM')
            ->assertSee('Masuk untuk melanjutkan')
            ->assertSee('login-logo', false)
            ->assertSee('Email')
            ->assertSee('Password')
            ->assertSee('Ingat saya')
            ->assertSee('Login')
            ->assertSee('data-toggle-password="#password"', false)
            ->assertSee('data-eye-open', false)
            ->assertSee('data-eye-closed', false);
    }

    public function test_logo_selalu_huruf_c_dan_bukan_inisial_nama_aplikasi(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<div class="login-logo"[^>]*>\s*C\s*<\/div>/', $html);
    }

    public function test_tidak_ada_skrip_inline_dan_tautan_lupa_password_tidak_tampil(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son(click|change|submit|input|load)\s*=/i', $html);
        $this->assertStringNotContainsString('Forgot your password', $html);
    }

    public function test_kolom_login_aksesibel_dan_error_ditandai(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'tidakada@test.id', 'password' => 'salah-salah'])
            ->assertRedirect('/login');

        $html = $this->from('/login')
            ->followingRedirects()
            ->post('/login', ['email' => 'tidakada@test.id', 'password' => 'salah-salah'])
            ->getContent();

        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('is-invalid', $html);
        $this->assertStringContainsString('value="tidakada@test.id"', $html);
    }
}
