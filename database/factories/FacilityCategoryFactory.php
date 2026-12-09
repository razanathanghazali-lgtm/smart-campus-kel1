<?php

namespace Database\Factories;

use App\Models\FacilityCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FacilityCategory> */
class FacilityCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word(),
            'max_sessions_per_day' => 1,
            'requires_approval' => false,
            'is_active' => true,
        ];
    }
}
