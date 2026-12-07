<?php

namespace Database\Seeders;

use App\Models\WorkAndTravelProgram;
use Illuminate\Database\Seeder;

class WorkAndTravelProgramSeeder extends Seeder
{
    public function run(): void
    {
        WorkAndTravelProgram::query()->firstOrCreate(['year' => 2027], [
            'code_program_type_id' => WorkAndTravelProgram::defaultCategoryId(), 'name' => 'Work & Travel 2027', 'starts_at' => '2027-07-01 00:00:00', 'duration' => 12, 'duration_unit' => 'months',
        ]);
    }
}
