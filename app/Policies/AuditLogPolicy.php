<?php

namespace App\Policies;

use App\Models\User;

/** Jejak audit hanya dapat dibaca Admin dan tidak dapat diubah dari aplikasi. */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
