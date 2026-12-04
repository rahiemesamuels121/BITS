<?php

namespace Database\Factories;

use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProgramRegistration> */
class ProgramRegistrationFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'program_id' => Program::factory(), 'details' => ['FirstName' => fake()->firstName(), 'LastName' => fake()->lastName(), 'Email' => fake()->safeEmail()]];
    }
}
