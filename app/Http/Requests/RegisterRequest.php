<?php

namespace App\Http\Requests;

use App\Support\NimNormalizer;
use App\Support\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:filter', 'max:150', 'unique:users,email'],
            'nim_nip' => ['required', 'string', 'max:40', 'unique:users,nim_nip'],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['nullable', 'string', Rule::in([Roles::STUDENT, Roles::LECTURER, Roles::STAFF])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email sudah terdaftar.',
            'nim_nip.unique' => 'NIM/NIP sudah terdaftar.',
            'password.confirmed' => 'Ulangi password harus sama.',
        ];
    }

    /** Normalized NIM (BR-09). */
    public function normalizedNim(): ?string
    {
        return NimNormalizer::normalize($this->input('nim_nip'));
    }
}
