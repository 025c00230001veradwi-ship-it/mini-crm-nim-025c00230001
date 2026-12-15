<?php

namespace Tests\Unit\Services;

use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    private function lead(User $owner, PipelineStatus $stage, int $value, string $source = 'Website'): Lead
    {
        $contact = Contact::factory()->ownedBy($owner)->create();

        return Lead::factory()->forContact($contact)->stage($stage)->create(['estimated_value' => $value, 'lead_source' => $source]);
    }

    public function test_ringkasan_dihitung_dari_agregasi_sql(): void
    {
        $sales = User::factory()->sales()->create();
        $this->lead($sales, PipelineStatus::New, 1_000_000);
        $this->lead($sales, PipelineStatus::Qualified, 2_000_000);
        $this->lead($sales, PipelineStatus::Won, 5_000_000);
        $this->lead($sales, PipelineStatus::Won, 3_000_000);
        $this->lead($sales, PipelineStatus::Lost, 700_000);

        $data = app(DashboardStats::class)->for($sales);
        $stats = $data['stats'];

        $this->assertSame(2, $stats['activeLeads']);
        $this->assertEquals(3_000_000, $stats['pipelineValue']);
        $this->assertSame(2, $stats['wonCount']);
        $this->assertEquals(8_000_000, $stats['wonValue']);
        $this->assertSame(1, $stats['lostCount']);
        $this->assertSame(67, $stats['winRate']);
        $this->assertSame(5, $data['byStage']->sum('total'));
    }

    public function test_win_rate_kosong_tanpa_lead_tertutup(): void
    {
        $sales = User::factory()->sales()->create();
        $this->lead($sales, PipelineStatus::New, 1_000_000);

        $this->assertNull(app(DashboardStats::class)->for($sales)['stats']['winRate']);
    }

    public function test_data_dibatasi_kepemilikan_dan_admin_melihat_semua(): void
    {
        $vera = User::factory()->sales()->create();
        $rian = User::factory()->sales()->create();
        $admin = User::factory()->admin()->create();
        $this->lead($vera, PipelineStatus::New, 1_000_000);
        $this->lead($rian, PipelineStatus::New, 1_000_000);

        $service = app(DashboardStats::class);

        $this->assertSame(1, $service->for($vera)['stats']['activeLeads']);
        $this->assertSame(2, $service->for($admin)['stats']['activeLeads']);
    }

    public function test_sumber_dan_tren_dikelompokkan_di_sql(): void
    {
        $sales = User::factory()->sales()->create();
        $this->lead($sales, PipelineStatus::New, 1, 'Website');
        $this->lead($sales, PipelineStatus::New, 1, 'Website');
        $this->lead($sales, PipelineStatus::Won, 4_000_000, 'Referral');

        $data = app(DashboardStats::class)->for($sales);

        $this->assertSame(['label' => 'Website', 'total' => 2], $data['sources']->first());
        $this->assertCount(6, $data['trend']['labels']);
        $this->assertSame(3, $data['trend']['leads'][5]);
        $this->assertEquals(4_000_000, $data['trend']['won'][5]);
    }

    public function test_aktivitas_per_kanal_dihitung_dengan_query_builder_dan_dibatasi_kepemilikan(): void
    {
        $vera = User::factory()->sales()->create();
        $rian = User::factory()->sales()->create();
        $admin = User::factory()->admin()->create();

        $leadVera = $this->lead($vera, PipelineStatus::New, 1_000_000);
        $leadRian = $this->lead($rian, PipelineStatus::New, 1_000_000);

        FollowUp::factory()->create(['lead_id' => $leadVera->id, 'channel' => 'Phone']);
        FollowUp::factory()->create(['lead_id' => $leadVera->id, 'channel' => 'Phone']);
        FollowUp::factory()->create(['lead_id' => $leadVera->id, 'channel' => 'Email']);
        FollowUp::factory()->create(['lead_id' => $leadRian->id, 'channel' => 'Meeting']);

        $stats = app(DashboardStats::class);

        // Urutan counts mengikuti FollowUp::CHANNELS: Phone, WhatsApp, Email, Meeting.
        $this->assertSame([2, 0, 1, 0], $stats->channelActivity($vera)['counts']);
        $this->assertSame([0, 0, 0, 1], $stats->channelActivity($rian)['counts']);
        $this->assertSame([2, 0, 1, 1], $stats->channelActivity($admin)['counts']);
        $this->assertSame(FollowUp::CHANNELS, $stats->channelActivity($admin)['labels']);
    }
}
