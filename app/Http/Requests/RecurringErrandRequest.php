<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the add and edit recurring errand form (F7) before the controller saves it.
 */
class RecurringErrandRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * The route group already allows only clients; ownership of an existing
     * rule is checked separately.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An empty item cost means no items to buy, so save it as 0.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('estimated_item_cost') === null || $this->input('estimated_item_cost') === '') {
            $this->merge(['estimated_item_cost' => 0]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'family_member_id' => [
                'required',
                Rule::exists('family_members', 'id')->where('client_id', $this->user()->id),
            ],
            'errand_category_id' => [
                'required',
                Rule::exists('errand_categories', 'id')->where('is_active', true),
            ],
            'description' => ['required', 'string', 'max:1000'],
            'day_of_month' => ['required', 'integer', 'between:1,28'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'estimated_item_cost' => ['numeric', 'min:0', 'max:1000000'],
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
            'family_member_id.exists' => 'Choose one of your own family members.',
            'errand_category_id.exists' => 'Choose a category from the list.',
            'day_of_month.between' => 'Choose a day from 1 to 28, so it exists in every month.',
            'scheduled_time.date_format' => 'Enter a time like 10:00.',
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
            'family_member_id' => 'family member',
            'errand_category_id' => 'category',
            'day_of_month' => 'day of the month',
            'scheduled_time' => 'time',
            'estimated_item_cost' => 'item cost',
        ];
    }
}
