<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'operator') ?? false;
    }

    public function rules(): array
    {
        return [
            'carrier_id' => ['sometimes', 'integer', 'exists:carriers,id'],
            'cargo_type' => ['sometimes', 'string', 'max:100'],
            'weight_kg' => ['sometimes', 'numeric', 'min:0.1'],
            'volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'expected_departure_at' => ['sometimes', 'date'],
            'expected_arrival_at' => ['sometimes', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'current_status' => ['sometimes', Rule::in(config('cargotrace.statuses'))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
