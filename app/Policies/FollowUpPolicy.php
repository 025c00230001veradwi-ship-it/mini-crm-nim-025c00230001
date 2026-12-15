<?php

namespace App\Policies;

use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;

/**
 * Kebijakan Otorisasi Follow-up.
 * Hak akses follow-up mengikuti kriteria kepemilikan entitas Lead induknya.
 */
class FollowUpPolicy
{
    /** Menentukan apakah pengguna dapat membuat follow-up pada lead tertentu. */
    public function create(User $user, Lead $lead): bool
    {
        return $lead->isOwnedBy($user);
    }

    /** Menentukan apakah pengguna dapat melihat detail follow-up. */
    public function view(User $user, FollowUp $followUp): bool
    {
        return $followUp->lead?->isOwnedBy($user) ?? false;
    }

    /** Menentukan apakah pengguna dapat memperbarui data follow-up. */
    public function update(User $user, FollowUp $followUp): bool
    {
        return $followUp->lead?->isOwnedBy($user) ?? false;
    }

    /** Menentukan apakah pengguna dapat menghapus follow-up tertentu. */
    public function delete(User $user, FollowUp $followUp): bool
    {
        return $followUp->lead?->isOwnedBy($user) ?? false;
    }
}
