<?php

namespace Database\Factories;

use App\Models\CodePaymentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CodePaymentType> */
class CodePaymentTypeFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => fake()->unique()->slug(2), 'name' => fake()->words(2, true)];
    }
}
