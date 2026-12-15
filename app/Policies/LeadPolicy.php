<?php

namespace App\Policies;

use App\Enums\PipelineStatus;
use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $lead->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Mengubah lead, status pipeline, dan follow-up mengikuti hak yang sama. */
    public function update(User $user, Lead $lead): bool
    {
        return $lead->isOwnedBy($user);
    }

    /** Slide 3: lead Lost tetap disimpan sebagai riwayat, jadi tidak boleh dihapus siapa pun. */
    public function delete(User $user, Lead $lead): bool
    {
        return $lead->pipeline_status !== PipelineStatus::Lost->value && $lead->isOwnedBy($user);
    }
}
