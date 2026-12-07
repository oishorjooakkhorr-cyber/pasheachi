<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Checks the choose-a-runner form (F4) before the controller assigns.
 */
class AssignRunnerRequest extends FormRequest
{
    /**
     * The route group allows only clients; errand ownership is checked in the controller.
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
            'runner_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', UserRole::Runner->value),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'runner_id.required' => 'Choose a runner from the list.',
            'runner_id.exists' => 'Choose a runner from the list.',
        ];
    }
}
