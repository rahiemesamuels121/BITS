<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkTravelApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkTravelApplication> */
class WorkTravelApplicationFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'year' => config('gpa.application_year'), 'application' => ['firstname' => fake()->firstName(), 'lastname' => fake()->lastName()], 'payment' => ['AmountPaid' => '100.00', 'CurrencyCode' => 'USD'], 'receipt_path' => 'work-travel/test/receipt.png', 'stages' => WorkTravelApplication::initialStages()];
    }
}
