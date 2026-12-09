<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\FacilityCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Facility> */
class FacilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'facility_category_id' => FacilityCategory::factory(),
            'name' => 'Ruang '.fake()->word(),
            'location' => 'Gedung '.fake()->word(),
            'capacity' => fake()->numberBetween(10, 50),
            'is_active' => true,
        ];
    }
}
