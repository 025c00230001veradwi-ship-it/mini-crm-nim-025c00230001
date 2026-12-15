<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konsep: event model Eloquent untuk jejak audit, otorisasi admin. Referensi: 9, 19, 10 (12.x), 16 (12.x).
 * Catatan bukti: nomor referensi mengacu ke daftar 35 referensi; keaktifan tautan dikroscek penyusun.
 * Isi controller/model/policy tidak dilampirkan, jadi tidak dinyatakan di sini (saya tidak tahu).
 */
class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembuatan_model_dicatat_beserta_pelakunya(): void
    {
        $sales = User::factory()->sales()->create();

        $this->actingAs($sales);
        $contact = Contact::factory()->ownedBy($sales)->create(['name' => 'Budi']);

        $log = AuditLog::query()->where('model_type', 'Contact')->where('model_id', $contact->id)->firstOrFail();

        $this->assertSame('created', $log->action);
        $this->assertSame($sales->id, $log->user_id);
        $this->assertSame('Budi', $log->changes['name']);
    }

    public function test_perubahan_status_pipeline_mencatat_nilai_lama_dan_baru(): void
    {
        $sales = User::factory()->sales()->create();
        $lead = Lead::factory()->ownedBy($sales)->create();

        $this->actingAs($sales)->patch(route('leads.status', $lead), ['pipeline_status' => 'Contacted'])->assertRedirect();

        $log = AuditLog::query()->where('model_type', 'Lead')->where('action', 'updated')->latest('id')->firstOrFail();

        $this->assertSame(['old' => 'New', 'new' => 'Contacted'], $log->changes['pipeline_status']);
        $this->assertSame($sales->id, $log->user_id);
    }

    public function test_penghapusan_kontak_dicatat(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::factory()->create();

        $this->actingAs($admin)->delete(route('contacts.destroy', $contact))->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'model_type' => 'Contact', 'model_id' => $contact->id, 'action' => 'deleted', 'user_id' => $admin->id,
        ]);
    }

    public function test_kenaikan_hak_akses_pengguna_dicatat_dan_kata_sandi_tidak_bocor(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->sales()->create();

        $this->actingAs($admin);
        $user->forceFill(['role' => 'admin'])->fill(['password' => 'rahasia-baru-123'])->save();

        $log = AuditLog::query()->where('model_type', 'User')->where('model_id', $user->id)->where('action', 'updated')->firstOrFail();

        $this->assertSame(['old' => 'sales', 'new' => 'admin'], $log->changes['role']);
        $this->assertStringNotContainsString('rahasia-baru-123', json_encode($log->changes));
        $this->assertSame('[disembunyikan]', $log->changes['password']['new']);
    }

    public function test_perubahan_tanpa_efek_tidak_membuat_log_baru(): void
    {
        $contact = Contact::factory()->create();
        $before = AuditLog::count();

        $contact->update(['name' => $contact->name]);

        $this->assertSame($before, AuditLog::count());
    }

    public function test_halaman_audit_hanya_untuk_admin_dan_menampilkan_log(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        Contact::factory()->create(['name' => 'Nama Terlacak']);

        $this->get(route('admin.audit-logs.index'))->assertOk()->assertSee('Nama Terlacak');
        $this->get(route('admin.audit-logs.index', ['type' => 'Lead']))->assertOk()->assertDontSee('Nama Terlacak');
    }
}
