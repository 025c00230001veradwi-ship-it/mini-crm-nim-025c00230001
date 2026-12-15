<?php

namespace Tests\Unit\Services;

use App\Services\Crm\LeadReport;
use Tests\TestCase;

class LeadReportTest extends TestCase
{
    public function test_periode_default_adalah_awal_bulan_sampai_hari_ini(): void
    {
        $this->travelTo('2026-12-15 10:30:00');

        $period = (new LeadReport)->period(null, null);

        $this->assertSame('2026-12-01 00:00:00', $period['from']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-15 23:59:59', $period['to']->format('Y-m-d H:i:s'));
    }

    public function test_periode_eksplisit_mencakup_seluruh_hari_awal_dan_akhir(): void
    {
        $period = (new LeadReport)->period('2026-01-10', '2026-01-20');

        $this->assertSame('2026-01-10 00:00:00', $period['from']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-01-20 23:59:59', $period['to']->format('Y-m-d H:i:s'));
    }
}
