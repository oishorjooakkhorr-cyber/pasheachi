<?php

namespace App\Http\Requests;

use App\Models\Dispute;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the "report a problem" form (F10).
 */
class StoreDisputeRequest extends FormRequest
{
    /**
     * Only the client who posted the errand can dispute it.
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
            'reason' => ['required', Rule::in(Dispute::REASONS)],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.in' => 'Choose a reason from the list.',
            'description.min' => 'Please describe the problem in at least 10 characters.',
        ];
    }
}
