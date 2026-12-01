<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'operator') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(config('cargotrace.exception_statuses'))],
            'severity' => ['sometimes', Rule::in(config('cargotrace.exception_severities'))],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
