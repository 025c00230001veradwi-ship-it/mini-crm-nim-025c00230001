<?php

namespace App\Services\LeadScoring;

use App\Models\Lead;

/** Kontrak penilai lead. Implementasi dapat ditukar (pola Strategy). */
interface LeadScorer
{
    public function score(Lead $lead): LeadScore;
}
