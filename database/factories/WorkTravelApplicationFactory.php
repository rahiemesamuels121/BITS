<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkTravelApplication;
use App\Services\WorkTravelApplicationService;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkTravelApplication> */
class WorkTravelApplicationFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (WorkTravelApplication $application): void {
            if ($application->application === null && $application->payment === null) {
                return;
            }
            app(WorkTravelApplicationService::class)->saveSteps($application, $application->application ?? [], $application->payment ?? [], $application->receipt_path ?? '');
            $application->refresh();
        });
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['application' => null, 'payment' => null, 'receipt_path' => null, 'stages' => [], 'submitted_at' => null]);
    }

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'year' => config('gpa.application_year'), 'application' => ['firstname' => fake()->firstName(), 'lastname' => fake()->lastName()], 'payment' => ['AmountPaid' => '100.00', 'CurrencyCode' => 'USD'], 'receipt_path' => 'work-travel/test/receipt.png', 'stages' => WorkTravelApplication::initialStages()];
    }
}
