<?php

namespace App\Services\LeadScoring;

use App\Models\Lead;

/** Menghitung Skor Lead dengan penilai berbasis aturan, lalu menyimpan hasilnya pada lead. */
final class LeadScoringService
{
    public function __construct(private readonly LeadScorer $scorer) {}

    public function scoreAndStore(Lead $lead): LeadScore
    {
        $score = $this->scorer->score($lead);

        $lead->forceFill([
            'lead_score' => $score->points,
            'score_version' => $score->version,
            'scored_at' => now(),
        ])->save();

        return $score;
    }
}
