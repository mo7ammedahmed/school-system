<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('enrollments.manage');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * On create (store) there is deliberately NO unique(student_id, semester_id)
     * rule: the store controller updates (reactivates) an existing row instead
     * of rejecting the duplicate. On update, the rule is enforced so a crafted
     * request cannot change student_id/semester_id into a conflicting pair and
     * trip the DB unique constraint (500).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'student_id' => ['required', 'exists:students,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'enrolled_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'withdrawn', 'completed'])],
        ];

        if ($this->isMethod('patch') || $this->isMethod('put')) {
            $enrollmentId = $this->route('enrollment')?->id;

            $rules['student_id'][] = Rule::unique('enrollments', 'student_id')
                ->where('semester_id', $this->input('semester_id'))
                ->ignore($enrollmentId);
        }

        return $rules;
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.unique' => 'This student is already enrolled in that semester.',
        ];
    }
}
