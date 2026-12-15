<?php

namespace App\Policies;

use App\Models\User;

/** Pengelolaan akun hanya untuk Admin (Slide 2: "Mengatur pengguna (akun Sales)"). */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ?User $target = null): bool
    {
        return $user->isAdmin();
    }

    /** Admin tidak boleh menghapus akunnya sendiri. */
    public function delete(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->id !== $target->id;
    }
}
