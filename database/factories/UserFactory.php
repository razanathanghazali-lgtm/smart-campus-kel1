<?php

namespace Database\Factories;

use App\Models\Faculty;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role_id' => Role::where('code', 'student')->value('id') ?? Role::factory(['code' => 'student', 'name' => 'Mahasiswa']),
            'faculty_id' => Faculty::inRandomOrder()->value('id'),
            'study_program_id' => StudyProgram::inRandomOrder()->value('id'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'nim_nip' => str_pad((string) fake()->unique()->numberBetween(1, 9999999999), 10, '0', STR_PAD_LEFT),
            'nim_legacy' => null,
            'academic_status' => 'active',
            'is_active' => true,
            'last_login_at' => fake()->optional()->dateTimeThisYear(),
            'remember_token' => Str::random(10),
        ];
    }
}
