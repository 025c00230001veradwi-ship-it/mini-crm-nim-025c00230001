<?php

namespace App\Services\Crm;

use App\Enums\PipelineStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Aturan perpindahan tahap pipeline. Dampaknya pada contacts.lifecycle_status
 * (Won -> Customer) ditangani App\Observers\LeadObserver.
 */
class LeadPipelineService
{
    /** Lead Won: status ditutup dan kontak berubah menjadi Customer (Slide 3). */
    public function markAsWon(Lead $lead): void
    {
        DB::transaction(function () use ($lead) {
            $lead->forceFill([
                'pipeline_status' => PipelineStatus::Won->value,
                'lost_reason' => null,
                'closed_at' => now(),
            ])->save();
        });
    }

    /** Lead Lost tetap disimpan sebagai riwayat (Slide 3). */
    public function markAsLost(Lead $lead, string $reason): void
    {
        DB::transaction(function () use ($lead, $reason) {
            $lead->forceFill([
                'pipeline_status' => PipelineStatus::Lost->value,
                'lost_reason' => $reason,
                'closed_at' => now(),
            ])->save();
        });
    }

    /**
     * Memindahkan lead ke tahap aktif. Jika sebelumnya sudah ditutup (Won/Lost),
     * data penutupan dihapus agar tidak bertentangan dengan statusnya.
     */
    public function moveTo(Lead $lead, string $stage): void
    {
        DB::transaction(function () use ($lead, $stage) {
            $lead->forceFill([
                'pipeline_status' => $stage,
                'closed_at' => null,
                'lost_reason' => null,
            ])->save();
        });
    }

    /** Menerapkan perubahan tahap sesuai nilai yang sudah divalidasi. */
    public function transition(Lead $lead, string $stage, ?string $lostReason = null): void
    {
        match ($stage) {
            PipelineStatus::Won->value => $this->markAsWon($lead),
            PipelineStatus::Lost->value => $this->markAsLost($lead, (string) $lostReason),
            default => $this->moveTo($lead, $stage),
        };
    }

    /** Menjalankan transisi tahap bila diizinkan; lead tertutup hanya dapat dibuka kembali oleh Admin. */
    public function transitionFor(User $user, Lead $lead, string $stage, ?string $lostReason = null): bool
    {
        if ($lead->isClosed() && ! $user->isAdmin()) {
            return false;
        }

        $this->transition($lead, $stage, $lostReason);

        return true;
    }
}
