<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isServiceUser() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'letter_type_id' => ['required', 'integer', 'exists:letter_types,id'],
            'purpose' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['purpose.required' => 'Keperluan wajib diisi.'];
    }
}
