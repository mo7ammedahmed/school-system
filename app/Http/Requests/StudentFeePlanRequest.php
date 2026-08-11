<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudentFeePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('fee-plans.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'fee_plan_id' => ['required', 'exists:fee_plans,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'due_date' => ['nullable', 'date'],
        ];
    }
}
