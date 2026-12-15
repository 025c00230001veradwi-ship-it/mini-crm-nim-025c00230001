<?php

namespace App\Services\LeadScoring;

use App\Models\Lead;

/**
 * Lead Scoring Engine berbasis aturan PHP sederhana. Hasilnya deterministik:
 * data yang sama selalu menghasilkan poin yang sama (tanpa AI/ML).
 *
 * Poin dasar 30, lalu ditambah/dikurangi:
 * prioritas, nilai estimasi, sumber referral, tipe perusahaan,
 * serta kelengkapan nomor WhatsApp dan email kontak.
 */
final class RuleBasedLeadScorer implements LeadScorer
{
    public const VERSION = 'rules-v1';

    public function score(Lead $lead): LeadScore
    {
        $features = LeadFeatures::fromLead($lead);
        $contact = $lead->contact;

        $points = 30;

        $points += match ($features['priority']) {
            'high' => 20,
            'medium' => 5,
            default => -10,
        };

        $points += match (true) {
            $features['estimated_value'] >= 50_000_000 => 10,
            $features['estimated_value'] >= 5_000_000 => 5,
            $features['estimated_value'] > 0 => 0,
            default => -5,
        };

        if (in_array($features['lead_source'], ['referral', 'rekomendasi'], true)) {
            $points += 15;
        }

        if ($features['contact_type'] === 'company') {
            $points += 5;
        }

        // Kelengkapan kontak: memudahkan follow-up, sehingga menaikkan poin.
        if (filled($contact->whatsapp)) {
            $points += 5;
        }

        if (filled($contact->email)) {
            $points += 5;
        }

        return new LeadScore(max(1, min(99, $points)), self::VERSION);
    }
}
