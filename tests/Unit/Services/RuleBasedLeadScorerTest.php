<?php

namespace Tests\Unit\Services;

use App\Models\Contact;
use App\Models\Lead;
use App\Services\LeadScoring\LeadScore;
use App\Services\LeadScoring\RuleBasedLeadScorer;
use Tests\TestCase;

class RuleBasedLeadScorerTest extends TestCase
{
    private function score(array $lead, string $contactType = 'Individual', array $contact = []): LeadScore
    {
        $model = new Lead($lead);
        $model->setRelation('contact', new Contact(['contact_type' => $contactType] + $contact));

        return (new RuleBasedLeadScorer)->score($model);
    }

    public function test_lead_prioritas_tinggi_bernilai_besar_dari_referral_berskor_tinggi(): void
    {
        $score = $this->score(
            ['priority' => 'High', 'estimated_value' => 60_000_000, 'lead_source' => 'Referral'],
            'Company',
        );

        // 30 + 20 + 10 + 15 + 5
        $this->assertSame(80, $score->points);
        $this->assertSame('rules-v1', $score->version);
    }

    public function test_lead_prioritas_rendah_tanpa_nilai_berskor_rendah(): void
    {
        $score = $this->score(['priority' => 'Low', 'estimated_value' => 0]);

        // 30 - 10 - 5
        $this->assertSame(15, $score->points);
    }

    public function test_whatsapp_dan_email_terisi_menambah_poin(): void
    {
        $lead = ['priority' => 'Medium', 'estimated_value' => 7_000_000, 'lead_source' => 'Website'];

        $kosong = $this->score($lead);
        $lengkap = $this->score($lead, 'Individual', ['whatsapp' => '081234567890', 'email' => 'a@test.id']);

        $this->assertSame(10, $lengkap->points - $kosong->points);
    }

    public function test_skor_selalu_berada_dalam_batas(): void
    {
        foreach (['Low', 'Medium', 'High'] as $priority) {
            foreach ([0, 1_000_000, 10_000_000, 100_000_000] as $value) {
                $p = $this->score(
                    ['priority' => $priority, 'estimated_value' => $value, 'lead_source' => 'referral'],
                    'Company',
                    ['whatsapp' => '0812', 'email' => 'a@test.id'],
                )->points;
                $this->assertGreaterThanOrEqual(1, $p);
                $this->assertLessThanOrEqual(99, $p);
            }
        }
    }

    public function test_hasil_deterministik(): void
    {
        $lead = ['priority' => 'Medium', 'estimated_value' => 7_000_000, 'lead_source' => 'Website'];

        $this->assertEquals($this->score($lead), $this->score($lead));
    }
}
