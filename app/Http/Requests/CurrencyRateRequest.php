<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the add and update exchange rate forms (F3) before the controller saves them.
 */
class CurrencyRateRequest extends FormRequest
{
    /**
     * The route group already allows only admins.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Currency codes are stored in capitals, so "usd" becomes "USD".
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'rate_to_bdt' => ['required', 'numeric', 'gt:0', 'max:99999999'],
        ];

        if ($this->isMethod('post')) {
            $rules['code'] = ['required', 'alpha:ascii', 'size:3', Rule::unique('currency_rates', 'code')];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.size' => 'Use the 3-letter currency code, like USD.',
            'code.alpha' => 'Use the 3-letter currency code, like USD.',
            'code.unique' => 'That currency already has a rate. Update it in the table below.',
            'rate_to_bdt.gt' => 'The rate must be more than 0.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'currency code',
            'rate_to_bdt' => 'rate',
        ];
    }
}
