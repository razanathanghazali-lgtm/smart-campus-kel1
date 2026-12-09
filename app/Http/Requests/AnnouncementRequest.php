<?php

namespace App\Http\Requests;

use App\Support\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(...Roles::announcementManagers()) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string'],
            'scope' => ['required', Rule::in(['all', 'faculty', 'program'])],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id', 'required_if:scope,faculty'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id', 'required_if:scope,program'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
