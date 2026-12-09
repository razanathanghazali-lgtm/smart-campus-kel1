<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'facility_id' => Facility::factory(),
            'session_id' => TimeSession::factory(),
            'booking_date' => now()->addDay()->toDateString(),
            'purpose' => fake()->sentence(),
            'status' => 'approved',
            'slot_key' => null,
        ];
    }
}
