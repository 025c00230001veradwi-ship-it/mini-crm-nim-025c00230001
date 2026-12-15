<?php

namespace App\Http\Requests;

use App\Enums\PipelineStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('lead'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pipeline_status' => ['required', Rule::enum(PipelineStatus::class)],
            'lost_reason' => ['required_if:pipeline_status,'.PipelineStatus::Lost->value, 'nullable', 'string', 'max:500'],
        ];
    }
}
