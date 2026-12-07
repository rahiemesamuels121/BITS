<?php

namespace Database\Factories;

use App\Models\WorkAndTravelProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkAndTravelProgram> */
class WorkAndTravelProgramFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2100, 2900);

        return ['code_program_type_id' => WorkAndTravelProgram::defaultCategoryId(), 'name' => 'Work & Travel '.$year, 'year' => $year, 'starts_at' => $year.'-07-01 00:00:00', 'duration' => 12, 'duration_unit' => 'months'];
    }
}
