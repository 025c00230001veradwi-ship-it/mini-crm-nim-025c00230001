<?php

namespace Tests\Unit\Services;

use App\Models\Contact;
use App\Models\Lead;
use App\Services\LeadScoring\LeadFeatures;
use Tests\TestCase;

class LeadFeaturesTest extends TestCase
{
    private function lead(array $lead, array $contact): Lead
    {
        $model = new Lead($lead);
        $model->setRelation('contact', new Contact($contact));

        return $model;
    }

    public function test_fitur_dinormalisasi_menjadi_huruf_kecil(): void
    {
        $features = LeadFeatures::fromLead($this->lead(
            ['estimated_value' => 1500000, 'priority' => 'High', 'lead_source' => ' Referral '],
            ['contact_type' => 'Company', 'industry' => 'Manufaktur', 'source' => 'Website'],
        ));

        $this->assertSame(1500000.0, $features['estimated_value']);
        $this->assertSame('high', $features['priority']);
        $this->assertSame('referral', $features['lead_source']);
        $this->assertSame('company', $features['contact_type']);
        $this->assertSame('manufaktur', $features['industry']);
        $this->assertSame('website', $features['contact_source']);
    }

    public function test_nilai_kosong_menjadi_unknown(): void
    {
        $features = LeadFeatures::fromLead($this->lead(
            ['estimated_value' => 0, 'priority' => 'Low'],
            ['contact_type' => 'Individual'],
        ));

        $this->assertSame('unknown', $features['lead_source']);
        $this->assertSame('unknown', $features['industry']);
        $this->assertSame('unknown', $features['contact_source']);
    }

    public function test_kolom_fitur_tidak_membocorkan_status_pipeline(): void
    {
        $forbidden = ['pipeline_status', 'closed_at', 'lost_reason', 'follow_up_count'];

        $this->assertSame([], array_intersect($forbidden, LeadFeatures::COLUMNS));
        $this->assertSame(LeadFeatures::COLUMNS, array_keys(LeadFeatures::fromLead($this->lead([], ['contact_type' => 'Individual']))));
    }
}
