<?php

namespace App\Services\Crm;

use App\Enums\ContactType;
use App\Enums\LifecycleStatus;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LeadService
{
    /** Isian kontak baru pada form lead; bukan kolom tabel leads. */
    public const NEW_CONTACT_FIELDS = ['new_contact_name', 'new_contact_company', 'new_contact_email', 'new_contact_phone'];

    /**
     * Membuat lead. Bila belum memilih customer, kontak Prospect dibuat di transaksi yang sama,
     * sehingga kegagalan menyimpan lead tidak meninggalkan kontak yatim (orphan contact).
     *
     * @param  array<string, mixed>  $data  data tervalidasi dari LeadRequest
     */
    public function create(User $user, array $data): Lead
    {
        return DB::transaction(function () use ($user, $data) {
            if (empty($data['contact_id'])) {
                $data['contact_id'] = $this->createProspect($user, $data)->id;
            }

            return Lead::create($this->resolvePayload($user, $data));
        });
    }

    /**
     * Memperbarui lead dan menyinkronkan status customer (LeadObserver) dalam satu transaksi.
     *
     * @param  array<string, mixed>  $data  data tervalidasi dari LeadRequest
     */
    public function update(User $user, Lead $lead, array $data): Lead
    {
        return DB::transaction(function () use ($user, $lead, $data) {
            $lead->update($this->resolvePayload($user, $data));

            return $lead;
        });
    }

    /** @return array<string, mixed> */
    public function formData(User $user, Lead $lead): array
    {
        return [
            'lead' => $lead,
            'contacts' => Contact::query()->ownedBy($user)->orderBy('name')->get(),
            'salesUsers' => User::salesOptions(),
            'priorities' => Lead::PRIORITIES,
        ];
    }

    /** @param array<string, mixed> $data */
    private function createProspect(User $user, array $data): Contact
    {
        Gate::forUser($user)->authorize('create', Contact::class);

        $company = $data['new_contact_company'] ?? null;

        return Contact::create([
            'name' => $data['new_contact_name'],
            'contact_type' => ($company ? ContactType::Company : ContactType::Individual)->value,
            'company_name' => $company,
            'email' => $data['new_contact_email'] ?? null,
            'phone' => $data['new_contact_phone'] ?? null,
            'source' => $data['lead_source'] ?? null,
            'lifecycle_status' => LifecycleStatus::Prospect->value,
            'assigned_sales_id' => $user->isAdmin() ? ($data['assigned_sales_id'] ?? null) : $user->id,
        ]);
    }

    /**
     * Sales hanya mengelola lead untuk kontaknya; Sales lead selalu konsisten dengan pemilik customer.
     *
     * @param  array<string, mixed>  $data  data tervalidasi dari LeadRequest
     * @return array<string, mixed>
     */
    public function resolvePayload(User $user, array $data): array
    {
        $data = Arr::except($data, self::NEW_CONTACT_FIELDS);

        $contact = Contact::query()->with('assignedSales')->findOrFail($data['contact_id']);
        Gate::forUser($user)->authorize('view', $contact);

        if (! $user->isAdmin()) {
            $data['assigned_sales_id'] = $user->id;

            return $data;
        }

        // Admin: Sales lead harus sama dengan Sales pemilik customer; kosong = ikut pemilik customer.
        $data['assigned_sales_id'] ??= $contact->assigned_sales_id;

        if ($contact->assigned_sales_id && (int) $data['assigned_sales_id'] !== (int) $contact->assigned_sales_id) {
            throw ValidationException::withMessages([
                'assigned_sales_id' => 'Sales lead harus sama dengan Sales pemilik customer ('.$contact->assignedSales?->name.').',
            ]);
        }

        return $data;
    }
}
