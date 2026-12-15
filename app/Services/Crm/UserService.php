<?php

namespace App\Services\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserService
{
    /**
     * Mengambil daftar pengguna bertipe sales untuk opsi dropdown.
     *
     * @return Collection<int, User>
     */
    public function getSalesOptions(): Collection
    {
        return User::salesOptions();
    }
}
