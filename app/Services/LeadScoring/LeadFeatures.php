<?php

namespace App\Services\LeadScoring;

use App\Models\Lead;

/**
 * Satu-satunya tempat yang menyusun atribut lead untuk Skor Lead berbasis aturan.
 *
 * Hanya atribut yang sudah diketahui saat lead dibuat. Status pipeline, closed_at,
 * lost_reason, dan jumlah follow-up sengaja TIDAK dipakai agar skor tidak bergantung
 * pada hasil akhir lead.
 */
final class LeadFeatures
{
    public const COLUMNS = [
        'estimated_value',
        'priority',
        'lead_source',
        'contact_type',
        'industry',
        'contact_source',
    ];

    /** @return array{estimated_value: float, priority: string, lead_source: string, contact_type: string, industry: string, contact_source: string} */
    public static function fromLead(Lead $lead): array
    {
        $contact = $lead->contact;

        return [
            'estimated_value' => (float) $lead->estimated_value,
            'priority' => self::text($lead->priority),
            'lead_source' => self::text($lead->lead_source),
            'contact_type' => self::text($contact->contact_type),
            'industry' => self::text($contact->industry),
            'contact_source' => self::text($contact->source),
        ];
    }

    private static function text(?string $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? 'unknown' : mb_strtolower($value);
    }
}
