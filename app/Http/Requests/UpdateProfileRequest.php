<?php

namespace App\Http\Requests;

use App\Support\NimNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:filter', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'nim_nip' => ['nullable', 'string', 'max:40', Rule::unique('users', 'nim_nip')->ignore($userId)],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
        ];
    }

    public function normalizedNim(): ?string
    {
        return NimNormalizer::normalize($this->input('nim_nip'));
    }
}
