<?php

namespace Database\Factories;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LetterRequest> */
class LetterRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'letter_type_id' => LetterType::factory(),
            'purpose' => fake()->sentence(),
            'status' => 'pending',
            'manual_verification' => false,
        ];
    }
}
