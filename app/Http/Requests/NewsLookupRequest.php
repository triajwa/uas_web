<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NewsLookupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'query' => ['sometimes', 'nullable', 'string', 'max:150'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function searchQuery(): string
    {
        return trim((string) $this->validated('query', ''));
    }

    public function resultLimit(): int
    {
        return (int) $this->validated('limit', 6);
    }
}
