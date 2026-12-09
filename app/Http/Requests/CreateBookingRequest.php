<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isServiceUser() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $maxDays = (int) config('campus.booking.max_days_ahead', 30);

        return [
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'session_id' => ['required', 'integer', 'exists:time_sessions,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addDays($maxDays)->toDateString()],
            'purpose' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'booking_date.after_or_equal' => 'Tanggal pemesanan tidak boleh lampau.',
            'booking_date.before_or_equal' => 'Tanggal pemesanan paling jauh '.(int) config('campus.booking.max_days_ahead', 30).' hari ke depan.',
        ];
    }
}
