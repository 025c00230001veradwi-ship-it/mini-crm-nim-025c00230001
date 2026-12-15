<?php

namespace App\Http\Requests;

use App\Enums\ContactType;
use App\Enums\LifecycleStatus;
use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    /** Dijalankan sebelum validasi. Ubah memakai ContactPolicy::update, tambah memakai create. */
    public function authorize(): bool
    {
        $contact = $this->route('contact');

        return $contact
            ? $this->user()->can('update', $contact)
            : $this->user()->can('create', Contact::class);
    }

    /** Normalisasi email sebelum validasi unique agar duplikasi beda huruf besar/kecil tetap tertolak. */
    protected function prepareForValidation(): void
    {
        if ($this->has('email') && is_string($this->input('email'))) {
            $email = mb_strtolower(trim($this->input('email')));
            $this->merge(['email' => $email === '' ? null : $email]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $contactId = $this->route('contact')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'contact_type' => ['required', Rule::enum(ContactType::class)],
            'company_name' => ['nullable', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('contacts', 'email')->ignore($contactId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:200'],
            'industry' => ['nullable', 'string', 'max:100'],
            // Nilai segmen lama (teks bebas) tetap valid bagi data yang sudah memilikinya, agar edit tidak gagal.
            'segment' => ['nullable', Rule::in(array_filter([...Contact::SEGMENTS, $this->route('contact')?->segment]))],
            'source' => ['nullable', 'string', 'max:100'],
            // Slide 3: kontak yang punya lead Won harus tetap Customer.
            'lifecycle_status' => ['required', Rule::in($this->allowedLifecycles())],
            'assigned_sales_id' => ['nullable', User::assignableRule($this->route('contact')?->assigned_sales_id)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['lifecycle_status.in' => 'Status tidak valid. Kontak yang memiliki lead Won harus berstatus Customer.'];
    }

    /** @return list<string> */
    private function allowedLifecycles(): array
    {
        $contact = $this->route('contact');
        $hasWon = $contact instanceof Contact
            && $contact->leads()->where('pipeline_status', PipelineStatus::Won->value)->exists();

        return $hasWon ? [LifecycleStatus::Customer->value] : Contact::LIFECYCLES;
    }
}
