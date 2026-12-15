<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\LeadScoring\LeadScoringService;
use Illuminate\Http\RedirectResponse;

/** Menghitung Skor Lead (berbasis aturan) untuk satu lead yang masih berjalan. */
class LeadScoreController extends Controller
{
    public function __invoke(Lead $lead, LeadScoringService $scoring): RedirectResponse
    {
        $this->authorize('update', $lead);

        if (! config('leadscoring.enabled')) {
            return back()->with('error', 'Fitur Skor Lead belum diaktifkan (LEAD_SCORING_ENABLED di .env).');
        }

        if ($lead->isClosed()) {
            return back()->with('error', 'Lead yang sudah ditutup tidak perlu diberi skor.');
        }

        $score = $scoring->scoreAndStore($lead->loadMissing('contact'));

        return back()->with('status', sprintf('Skor Lead: %d dari 100 (%s).', $score->points, $score->version));
    }
}
