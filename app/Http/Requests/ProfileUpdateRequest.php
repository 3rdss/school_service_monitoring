<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\PersonalName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Keep profile validation messages with the profile form.
     */
    protected $errorBag = 'updateProfileInformation';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'first_name' => PersonalName::normalizeInput($this->input('first_name')),
            'middle_name' => PersonalName::normalizeInput($this->input('middle_name')),
            'last_name' => PersonalName::normalizeInput($this->input('last_name')),
            'suffix' => PersonalName::normalizeInput($this->input('suffix')),
            // Only the Super Admin may change a Company Admin's email, so it must be re-confirmed.
            'email' => $this->user()?->role === 'admin'
                ? $this->user()->email
                : mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...PersonalName::validationRules(),
            'email' => [
                'required',
                'string',
                'email',
                'regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
        ];
    }
}
