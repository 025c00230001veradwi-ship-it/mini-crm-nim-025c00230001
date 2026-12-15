<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowUpReminderTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Lead} */
    private function salesWithLead(): array
    {
        $sales = User::factory()->sales()->create();

        return [$sales, Lead::factory()->forContact(Contact::factory()->ownedBy($sales)->create())->create()];
    }

    /** @return array<string, mixed> Tanggal relatif terhadap "sekarang" agar test tidak kedaluwarsa. */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'activity_datetime' => now()->subHour()->format('Y-m-d H:i'),
            'channel' => 'Phone',
            'activity_summary' => 'Telepon awal',
            'next_followup_at' => now()->addDays(3)->format('Y-m-d H:i'),
        ], $extra);
    }

    public function test_reminder_tersimpan_dan_dapat_dikosongkan(): void
    {
        [$sales, $lead] = $this->salesWithLead();

        $this->actingAs($sales)->post(route('follow-ups.store', $lead), $this->payload(['reminder_minutes' => 30]))->assertRedirect();
        $this->actingAs($sales)->post(route('follow-ups.store', $lead), $this->payload())->assertRedirect();

        $this->assertEqualsCanonicalizing([null, 30], FollowUp::pluck('reminder_minutes')->all());
    }

    public function test_nilai_reminder_di_luar_pilihan_ditolak(): void
    {
        [$sales, $lead] = $this->salesWithLead();

        $this->actingAs($sales)->post(route('follow-ups.store', $lead), $this->payload(['reminder_minutes' => 7]))
            ->assertSessionHasErrors('reminder_minutes');

        $this->assertSame(0, FollowUp::count());
    }

    public function test_reminder_aktif_hanya_di_dalam_jendela_pengingat(): void
    {
        $followUp = new FollowUp(['reminder_minutes' => 30]);

        $followUp->next_followup_at = now()->addMinutes(20);
        $this->assertTrue($followUp->isReminderActive(), 'Di dalam jendela 30 menit harus aktif.');

        $followUp->next_followup_at = now()->addMinutes(45);
        $this->assertFalse($followUp->isReminderActive(), 'Di luar jendela 30 menit tidak aktif.');

        $followUp->reminder_minutes = null;
        $followUp->next_followup_at = now()->addMinutes(5);
        $this->assertFalse($followUp->isReminderActive(), 'Tanpa reminder_minutes tidak pernah aktif.');
    }
}
