<?php

namespace Database\Seeders;

use App\Models\CodePaymentType;
use Illuminate\Database\Seeder;

class CodePaymentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([CodePaymentType::REGISTRATION => 'Registration', CodePaymentType::PROGRAM_FEE => 'Program fee'] as $code => $name) {
            CodePaymentType::query()->firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
