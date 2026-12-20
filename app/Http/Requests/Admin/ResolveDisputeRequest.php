<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checks an admin's refund decision on a dispute (F10): the refund must be
 * more than zero and never more than the client paid.
 */
class ResolveDisputeRequest extends FormRequest
{
    /**
     * The route group already allows only admins.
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
            'refund_amount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $payment = $this->route('dispute')->errand->payment;

                    if ($payment === null) {
                        $fail('This errand has no payment to refund.');

                        return;
                    }

                    if (round((float) $value, 2) > round((float) $payment->amount_bdt, 2)) {
                        $fail('The refund cannot be more than the amount paid (BDT '.number_format((float) $payment->amount_bdt, 2).').');
                    }
                },
            ],
            'resolution_note' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'refund_amount' => 'refund amount',
            'resolution_note' => 'note',
        ];
    }
}
