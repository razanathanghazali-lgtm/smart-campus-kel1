<?php

namespace Database\Factories;

use App\Models\LetterType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LetterType> */
class LetterTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->word(),
            'name' => 'Surat '.fake()->word(),
            'requires_active_status' => false,
            'is_active' => true,
        ];
    }
}
