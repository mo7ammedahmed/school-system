<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('users.manage');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => [
                Rule::requiredIf($this->isMethod('post')),
                'string',
                'min:8',
                'confirmed',
            ],
            'role' => ['required', 'string', Rule::in(['admin', 'accountant', 'teacher', 'student', 'parent'])],
        ];
    }

    /**
     * Messages for common validation failures.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'A password is required for new users.',
            'role.in' => 'Please select a valid role.',
        ];
    }
}
