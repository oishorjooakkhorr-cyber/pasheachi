<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('errand_categories', 'name')->ignore($this->route('category')),
            ],
            'base_service_fee' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }
}
