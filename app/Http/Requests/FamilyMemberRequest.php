<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the add and edit family member form (F1) before the controller saves it.
 */
class FamilyMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * The route group already allows only clients; ownership of an existing
     * family member is checked separately.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'relation' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'address' => ['required', 'string', 'max:255'],
            'district' => ['required', Rule::in(config('districts'))],
            'care_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a Bangladeshi mobile number, like 01712345678.',
            'district.in' => 'Choose a district from the list.',
        ];
    }
}
