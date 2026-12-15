<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeadRequest extends FormRequest
{
    /** Dijalankan sebelum validasi. Ubah memakai LeadPolicy::update, tambah memakai create. */
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead
            ? $this->user()->can('update', $lead)
            : $this->user()->can('create', Lead::class);
    }

    /** Status pipeline tidak diubah di form ini; gunakan aksi updateStatus. */
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isNew = ! $this->route('lead');

        return [
            // Saat membuat lead: pilih customer, atau isi data kontak baru (salah satu).
            'contact_id' => $isNew
                ? ['nullable', 'required_without:new_contact_name', 'exists:contacts,id']
                : ['required', 'exists:contacts,id'],
            ...($isNew ? [
                'new_contact_name' => ['nullable', 'string', 'max:150', Rule::prohibitedIf(fn () => $this->filled('contact_id'))],
                'new_contact_company' => ['nullable', 'string', 'max:150'],
                'new_contact_email' => ['nullable', 'email', 'max:150', Rule::unique('contacts', 'email')],
                'new_contact_phone' => ['nullable', 'string', 'max:30'],
            ] : []),
            'lead_title' => ['required', 'string', 'max:150'],
            'product_or_service' => ['nullable', 'string', 'max:150'],
            'requirement' => ['nullable', 'string', 'max:2000'],
            'lead_source' => ['nullable', 'string', 'max:100'],
            'estimated_value' => ['required', 'numeric', 'min:0'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'assigned_sales_id' => ['nullable', User::assignableRule($this->route('lead')?->assigned_sales_id)],
            'expected_close_date' => ['nullable', 'date'],
        ];
    }
}
