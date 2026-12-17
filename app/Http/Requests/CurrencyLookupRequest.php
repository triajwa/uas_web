<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CurrencyLookupRequest extends FormRequest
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
            'base' => ['sometimes', 'string', 'size:3', 'alpha'],
            'symbols' => ['sometimes', 'nullable', 'string', 'max:100', 'regex:/^[A-Za-z,\s]+$/'],
            'amount' => ['sometimes', 'numeric', 'gt:0', 'max:1000000000'],
        ];
    }

    public function baseCurrency(): string
    {
        return strtoupper((string) $this->validated('base', 'USD'));
    }

    /**
     * @return array<int, string>
     */
    public function targetSymbols(): array
    {
        $raw = (string) $this->validated('symbols', '');
        if (trim($raw) === '') {
            return ['IDR', 'EUR', 'SGD', 'GBP', 'JPY', 'CNY', 'MYR'];
        }

        return array_values(array_filter(array_map(
            static fn (string $code): string => strtoupper(trim($code)),
            explode(',', $raw),
        )));
    }

    public function amountValue(): float
    {
        return (float) $this->validated('amount', 1);
    }
}
