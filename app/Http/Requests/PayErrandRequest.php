<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checks the checkout form (F8) before the controller takes the payment.
 */
class PayErrandRequest extends FormRequest
{
    /**
     * Only the client who posted the errand can pay for it.
     */
    public function authorize(): bool
    {
        return (int) $this->route('errand')->client_id === (int) $this->user()->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'agree' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'agree.accepted' => 'Please confirm that you understand how the escrow payment works.',
        ];
    }
}
