<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3), 'description' => fake()->paragraph(),
            'code_service_type_id' => fn () => DB::table('code_service_type')->insertGetId(['name' => fake()->unique()->word()]),
        ];
    }
}
