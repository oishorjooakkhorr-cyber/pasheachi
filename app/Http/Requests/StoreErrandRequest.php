<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the post-an-errand form (F2) before the controller saves it.
 */
class StoreErrandRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * The route group already allows only clients; whether the family member
     * is theirs is checked in the rules below.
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
            'errand_category_id' => [
                'required',
                Rule::exists('errand_categories', 'id')->where('is_active', true),
            ],
            'family_member_id' => [
                'required',
                Rule::exists('family_members', 'id')->where('client_id', $this->user()->id),
            ],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'description' => ['required', 'string', 'max:1000'],
            'item_cost' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'is_urgent' => ['nullable', 'boolean'],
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
            'errand_category_id.exists' => 'Choose a category from the list.',
            'family_member_id.exists' => 'Choose one of your own family members.',
            'scheduled_at.after' => 'The date and time must be in the future.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'errand_category_id' => 'category',
            'family_member_id' => 'family member',
            'scheduled_at' => 'date and time',
            'item_cost' => 'item cost',
            'is_urgent' => 'emergency option',
        ];
    }
}
