<?php

namespace App\Http\Requests;

use App\Support\Privacy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardianRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('guardians.manage');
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
            $this->merge(['national_id' => $this->route('guardian')?->national_id]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $guardianId = $this->route('guardian')?->id;

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('parents', 'email')->ignore($guardianId)],
            'national_id' => ['nullable', 'string', 'max:30'],
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', 'parent'))),
                Rule::unique('parents', 'user_id')->ignore($guardianId),
            ],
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
            'user_id.unique' => 'That user account is already linked to another guardian.',
        ];
    }
}
