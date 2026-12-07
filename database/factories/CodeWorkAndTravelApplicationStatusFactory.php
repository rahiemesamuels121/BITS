<?php

namespace Database\Factories;

use App\Models\CodeWorkAndTravelApplicationStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CodeWorkAndTravelApplicationStatus> */
class CodeWorkAndTravelApplicationStatusFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => fake()->unique()->word(), 'name' => fake()->words(2, true)];
    }
}
