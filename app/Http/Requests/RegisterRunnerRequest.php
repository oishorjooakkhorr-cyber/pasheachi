<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validation for the runner sign-up form (F11).
 */
class RegisterRunnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'district' => ['required', Rule::in(config('districts'))],
            'nid_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'police_clearance' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a Bangladeshi mobile number like 01712345678.',
            'district.in' => 'Please choose a district from the list.',
            'nid_document.mimes' => 'The NID must be a JPG, PNG or PDF file.',
            'police_clearance.mimes' => 'The police clearance must be a JPG, PNG or PDF file.',
            'nid_document.max' => 'The NID must be 5 MB or smaller.',
            'police_clearance.max' => 'The police clearance must be 5 MB or smaller.',
            'profile_photo.max' => 'The photo must be 5 MB or smaller.',
        ];
    }
}
