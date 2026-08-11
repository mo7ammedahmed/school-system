<?php

namespace App\Http\Requests;

use App\Support\Privacy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('students.manage');
    }

    /**
     * When national ID collection is switched off (PDPL), the field must not
     * be (re)stored through the form no matter what the client sends:
     *
     *  - create: any submitted value is discarded (stored as NULL), and
     *  - update: the currently stored value is preserved — a submitted
     *    change is ignored rather than applied, and nothing is silently wiped
     *    (stored IDs stay visible on the Privacy screen until removed).
     */
    protected function prepareForValidation(): void
    {
        if (! Privacy::nationalIdCollectionEnabled()) {
            $this->merge(['national_id' => $this->route('student')?->national_id]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $studentId = $this->route('student')?->id;

        return [
            'student_number' => ['required', 'string', 'max:30', Rule::unique('students', 'student_number')->ignore($studentId)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'graduated', 'transferred', 'withdrawn'])],
            'parent_id' => ['nullable', 'exists:parents,id'],
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('students', 'user_id')->ignore($studentId)],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.unique' => 'That user account is already linked to another student.',
        ];
    }
}
