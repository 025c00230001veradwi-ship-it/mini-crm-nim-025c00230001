<?php

namespace App\Http\Requests;

use App\Enums\FollowUpChannel;
use App\Models\FollowUp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FollowUpRequest extends FormRequest
{
    /** Tambah mengikuti kepemilikan lead; ubah mengikuti kepemilikan lead dari follow-up. Dicek sebelum validasi. */
    public function authorize(): bool
    {
        $followUp = $this->route('follow_up');

        if ($followUp instanceof FollowUp) {
            $followUp->loadMissing('lead');

            return $this->user()->can('update', $followUp);
        }

        return $this->user()->can('create', [FollowUp::class, $this->route('lead')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'activity_datetime' => ['required', 'date'],
            'channel' => ['required', Rule::enum(FollowUpChannel::class)],
            'activity_summary' => ['required', 'string', 'max:1000'],
            'followup_result' => ['nullable', 'string', 'max:1000'],
            'next_action' => ['nullable', 'string', 'max:200'],
            'reminder_minutes' => ['nullable', 'integer', Rule::in(array_keys(FollowUp::REMINDER_OPTIONS))],
            'next_followup_at' => ['nullable', 'date', 'after_or_equal:activity_datetime'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'next_followup_at.after_or_equal' => 'Tanggal follow-up berikutnya tidak boleh lebih awal dari tanggal aktivitas.',
        ];
    }
}
