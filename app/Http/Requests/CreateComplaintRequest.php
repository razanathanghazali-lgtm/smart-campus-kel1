<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isServiceUser() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'category' => ['required', Rule::in(['electric', 'ac', 'furniture', 'network', 'cleanliness', 'other'])],
            'description' => ['required', 'string', 'max:500'],
            // FR-C1 / NFR-3 / I-07: JPG/PNG only, max 2 MB, real MIME checked.
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'photo.mimes' => 'Foto harus JPG/PNG.',
            'photo.max' => 'Ukuran foto melebihi 2 MB.',
        ];
    }
}
