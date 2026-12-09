<?php

namespace Database\Factories;

use App\Models\TimeSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TimeSession> */
class TimeSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Sesi '.fake()->word(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'is_active' => true,
        ];
    }
}
