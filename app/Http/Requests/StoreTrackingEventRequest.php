<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'operator') ?? false;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['nullable', Rule::in(['STATUS_UPDATE', 'LOCATION_SCAN', 'CUSTOMS_CLEARANCE', 'EXCEPTION_LOGGED'])],
            'status' => ['required', Rule::in(config('cargotrace.statuses'))],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'location_name' => ['required_without:location_id', 'nullable', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:1000'],
            'occurred_at' => ['required', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ];
    }
}
