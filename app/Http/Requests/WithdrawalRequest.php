<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checks a runner's payout request (F15). The controller checks the balance
 * again inside a transaction, so two quick requests cannot overdraw it.
 */
class WithdrawalRequest extends FormRequest
{
    /**
     * The route group already allows only approved runners.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $balance = (float) $this->user()->balance;

                    if (round((float) $value, 2) > $balance) {
                        $fail('You cannot withdraw more than your balance of BDT '.number_format($balance, 2).'.');
                    }
                },
            ],
            'bkash_number' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.decimal' => 'The amount can have at most 2 decimal places.',
            'amount.gt' => 'The amount must be more than zero.',
            'bkash_number.regex' => 'Enter an 11-digit Bangladeshi mobile number, for example 01712345678.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bkash_number' => 'bKash number',
        ];
    }
}
