<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $timestamp = now();

        foreach (['Educational & travel loan', 'Brand building and communication'] as $name) {
            DB::table('code_service_type')->insertOrIgnore([
                'name' => $name,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }
    }
}
