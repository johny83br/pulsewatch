<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'group_id' => ['nullable', 'uuid', 'exists:monitor_groups,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'url' => ['required', 'url', 'max:2048'],
            'method' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS']),
            ],
            'headers' => ['nullable', 'array'],
            'headers.*' => ['string', 'max:8192'],
            'request_body' => ['nullable', 'array'],
            'expected_status_codes' => ['sometimes', 'required', 'array', 'min:1'],
            'expected_status_codes.*' => ['required', 'integer', 'distinct', 'between:100,599'],
            'interval_seconds' => ['sometimes', 'required', 'integer', 'min:1'],
            'timeout_ms' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }
}
