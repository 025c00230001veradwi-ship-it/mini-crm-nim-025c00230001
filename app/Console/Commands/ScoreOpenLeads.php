<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Services\LeadScoring\LeadScoringService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ScoreOpenLeads extends Command
{
    protected $signature = 'crm:score-leads';

    protected $description = 'Hitung ulang Skor Lead (berbasis aturan) untuk semua lead yang masih berjalan.';

    public function handle(LeadScoringService $scoring): int
    {
        if (! config('leadscoring.enabled')) {
            $this->error('Fitur Skor Lead belum diaktifkan (LEAD_SCORING_ENABLED).');

            return self::FAILURE;
        }

        $query = Lead::query()->active()->with('contact');
        $total = $query->count();

        if ($total === 0) {
            $this->info('Tidak ada lead aktif yang perlu diberi skor.');

            return self::SUCCESS;
        }

        $processed = 0;
        $failed = 0;

        $this->withProgressBar($query->lazyById(100), function (Lead $lead) use ($scoring, &$processed, &$failed) {
            try {
                $scoring->scoreAndStore($lead);
                $processed++;
            } catch (Throwable $e) {
                $failed++;
                Log::error("Gagal memberi skor pada Lead ID {$lead->id}: {$e->getMessage()}");
            }
        });

        $this->newLine();
        $this->info("Pemrosesan selesai: {$processed} berhasil, {$failed} gagal dari total {$total} lead.");

        return self::SUCCESS;
    }
}
