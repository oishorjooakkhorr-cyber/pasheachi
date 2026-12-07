<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the cost estimate form (F3) before the controller calculates.
 */
class EstimateCostRequest extends FormRequest
{
    /**
     * The route group already allows only clients.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Both fields are optional so the page can open empty.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'errand_category_id' => [
                'nullable',
                Rule::exists('errand_categories', 'id')->where('is_active', true),
            ],
            'item_cost' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'errand_category_id.exists' => 'Choose a category from the list.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'errand_category_id' => 'category',
            'item_cost' => 'item cost',
        ];
    }
}
