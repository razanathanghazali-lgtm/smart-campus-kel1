<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Complaint> */
class ComplaintFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'facility_id' => Facility::factory(),
            'category' => 'other',
            'description' => fake()->sentence(),
            'status' => 'reported',
        ];
    }
}
