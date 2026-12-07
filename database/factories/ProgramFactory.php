<?php

namespace Database\Factories;

use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/** @extends Factory<Program> */
class ProgramFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->sentence(3), 'description' => fake()->paragraph(), 'code_program_type_id' => fn () => DB::table('code_program_type')->insertGetId(['name' => fake()->unique()->word()]), 'starts_at' => null, 'duration' => null, 'duration_unit' => 'days'];
    }
}
