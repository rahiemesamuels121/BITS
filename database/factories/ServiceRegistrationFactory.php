<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceRegistration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceRegistration> */
class ServiceRegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'service_id' => Service::factory(),
            'details' => ['FirstName' => fake()->firstName(), 'LastName' => fake()->lastName(), 'Email' => fake()->safeEmail(), 'PhoneNumber' => fake()->phoneNumber()],
        ];
    }
}
