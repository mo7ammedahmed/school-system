<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FeePlanRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
