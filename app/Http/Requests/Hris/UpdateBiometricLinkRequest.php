<?php

namespace App\Http\Requests\Hris;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBiometricLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()->role?->name, ['HR Office', 'HRMO Head'], true);
    }

    protected function prepareForValidation(): void
    {
        $id = $this->input('biometric_id');
        if (is_string($id) && ctype_digit($id)) {
            $this->merge(['biometric_id' => ltrim($id, '0') ?: '0']);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'biometric_id' => ['present', 'nullable', 'regex:/\A[0-9]+\z/', 'integer', 'between:1,4294967295'],
            'correct_existing_link' => ['sometimes', 'boolean'],
            'verify_only' => ['sometimes', 'boolean'],
            'update_effective_from' => ['sometimes', 'boolean'],
            'effective_from' => ['required_if:update_effective_from,true', 'nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
            'effective_to' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s', ...($this->filled('effective_from') ? ['after:effective_from'] : [])],
            'previous_effective_to' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['biometric_id.regex' => __('onboarding.biometric_digits')];
    }
}
