<?php

namespace Tests\Feature;

use App\Enums\LifecycleStatus;
use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class QueryAndSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_seluruh_halaman_utama_dan_edit_bebas_lazy_loading(): void
    {
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->sales()->create();
        $contact = Contact::factory()->ownedBy($sales)->create();
        $lead = Lead::factory()->forContact($contact)->create();
        $followUp = FollowUp::factory()->for($lead)->create(['created_by' => $sales->id]);

        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): never {
            throw new \RuntimeException('Lazy loading terdeteksi: '.$model::class.'::'.$relation);
        });

        try {
            $this->actingAs($admin);

            $this->get(route('dashboard'))->assertOk();
            $this->get(route('contacts.index'))->assertOk();
            $this->get(route('contacts.show', $contact))->assertOk();
            $this->get(route('leads.index'))->assertOk();
            $this->get(route('leads.pipeline'))->assertOk();
            $this->get(route('leads.show', $lead))->assertOk();
            $this->get(route('follow-ups.index'))->assertOk();
            $this->get(route('follow-ups.edit', $followUp))->assertOk();
            $this->get(route('reports.index'))->assertOk();
            $this->get(route('users.index'))->assertOk();
            $this->get(route('admin.audit-logs.index'))->assertOk();
        } finally {
            Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
                Log::warning('Lazy loading terdeteksi (potensi N+1).', ['model' => $model::class, 'relation' => $relation]);
            });
        }
    }

    public function test_hapus_lead_won_mengembalikan_status_customer_secara_atomik(): void
    {
        $admin = User::factory()->admin()->create();
        $contact = Contact::factory()->ownedBy($admin)->create();
        $lead = Lead::factory()->forContact($contact)->create();
        $lead->markAsWon();

        $this->assertSame(LifecycleStatus::Customer->value, $contact->fresh()->lifecycle_status);

        $this->actingAs($admin)->delete(route('leads.destroy', $lead))
            ->assertRedirect(route('leads.index'));

        $this->assertDatabaseMissing('leads', ['id' => $lead->id]);
        $this->assertSame(LifecycleStatus::Prospect->value, $contact->fresh()->lifecycle_status);
    }

    public function test_proteksi_idor_penuh_pada_aksi_edit_update_delete_status_dan_skor(): void
    {
        $vera = User::factory()->sales()->create();
        $rian = User::factory()->sales()->create();

        $rianContact = Contact::factory()->ownedBy($rian)->create();
        $rianLead = Lead::factory()->forContact($rianContact)->create();
        $rianFollowUp = FollowUp::factory()->for($rianLead)->create(['created_by' => $rian->id]);

        $this->actingAs($vera);

        // IDOR Contact
        $this->get(route('contacts.edit', $rianContact))->assertForbidden();
        $this->put(route('contacts.update', $rianContact), [
            'name' => 'Ubah Paksa', 'contact_type' => 'Individual', 'lifecycle_status' => 'Prospect',
        ])->assertForbidden();
        $this->delete(route('contacts.destroy', $rianContact))->assertForbidden();

        // IDOR Lead + Status + Score
        $this->get(route('leads.edit', $rianLead))->assertForbidden();
        $this->put(route('leads.update', $rianLead), [
            'contact_id' => $rianContact->id, 'lead_title' => 'Ubah Paksa', 'estimated_value' => 1000, 'priority' => 'Low',
        ])->assertForbidden();
        $this->delete(route('leads.destroy', $rianLead))->assertForbidden();
        $this->patch(route('leads.status', $rianLead), ['pipeline_status' => 'Contacted'])->assertForbidden();
        $this->post(route('leads.score', $rianLead))->assertForbidden();

        // IDOR Follow-up
        $this->get(route('follow-ups.edit', $rianFollowUp))->assertForbidden();
        $this->put(route('follow-ups.update', $rianFollowUp), [
            'activity_datetime' => now()->toDateTimeString(), 'channel' => 'Phone', 'activity_summary' => 'Ubah Paksa',
        ])->assertForbidden();
        $this->delete(route('follow-ups.destroy', $rianFollowUp))->assertForbidden();

        // IDOR Role Admin (User Management, Laporan, Audit Log)
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.edit', $rian))->assertForbidden();
        $this->put(route('users.update', $rian), [
            'name' => 'Hack', 'email' => $rian->email, 'role' => 'admin', 'account_status' => 'aktif',
        ])->assertForbidden();
        $this->delete(route('users.destroy', $rian))->assertForbidden();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('admin.audit-logs.index'))->assertForbidden();
    }

    public function test_mass_assignment_ditolak_pada_atribut_sensitif_model(): void
    {
        $this->assertThrows(fn () => User::create([
            'name' => 'Bypass', 'email' => 'bypass@crm.test', 'password' => 'password123', 'role' => 'admin',
        ]), MassAssignmentException::class);

        $this->assertThrows(fn () => Contact::create([
            'name' => 'Bypass', 'contact_type' => 'Individual', 'contact_code' => 'CTC-HACK',
        ]), MassAssignmentException::class);

        $this->assertThrows(fn () => AuditLog::create([
            'id' => 9999, 'action' => 'created', 'model_type' => 'User', 'model_id' => 1, 'description' => 'x',
        ]), MassAssignmentException::class);
    }
}
