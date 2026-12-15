<?php

namespace App\Services\Crm;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ContactService
{
    /** Mengambil detail kontak beserta relasi Eager Loading. */
    public function getDetail(Contact $contact): Contact
    {
        return $contact->load(['assignedSales', 'leads.assignedSales']);
    }

    /**
     * Sales hanya dapat menugaskan data kepada dirinya sendiri.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function scopePayload(User $user, array $data): array
    {
        if (! $user->isAdmin()) {
            $data['assigned_sales_id'] = $user->id;
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    public function create(User $user, array $data): Contact
    {
        return DB::transaction(fn () => Contact::create($this->scopePayload($user, $data)));
    }

    /** @param array<string, mixed> $data */
    public function update(User $user, Contact $contact, array $data): Contact
    {
        DB::transaction(function () use ($user, $contact, $data) {
            $contact->update($this->scopePayload($user, $data));

            // Lead mengikuti Sales pemilik customer agar data tetap konsisten.
            if ($contact->wasChanged('assigned_sales_id')) {
                $contact->leads()->get()->each->update(['assigned_sales_id' => $contact->assigned_sales_id]);
            }
        });

        return $contact;
    }

    /** Customer yang sudah punya lead tidak boleh dihapus (menjaga riwayat). */
    public function delete(Contact $contact): bool
    {
        if ($contact->leads()->exists()) {
            return false;
        }

        DB::transaction(fn () => $contact->delete());

        return true;
    }
}
