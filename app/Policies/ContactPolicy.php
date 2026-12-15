<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    /** Menentukan apakah pengguna dapat melihat daftar kontak. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Menentukan apakah pengguna dapat melihat detail kontak tertentu. */
    public function view(User $user, Contact $contact): bool
    {
        return $contact->isOwnedBy($user);
    }

    /** Menentukan apakah pengguna dapat membuat kontak baru. */
    public function create(User $user): bool
    {
        return true;
    }

    /** Menentukan apakah pengguna dapat memperbarui data kontak. */
    public function update(User $user, Contact $contact): bool
    {
        return $contact->isOwnedBy($user);
    }

    /** Menentukan apakah pengguna dapat menghapus kontak tertentu. */
    public function delete(User $user, Contact $contact): bool
    {
        return $contact->isOwnedBy($user);
    }

    /** Menentukan apakah pengguna dapat mengekspor data kontak. */
    public function export(User $user): bool
    {
        return true;
    }
}
