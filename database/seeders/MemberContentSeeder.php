<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MemberContentSeeder extends Seeder
{
    public function run(): void
    {
        Role::member();
        foreach (['Training', 'Youth Mobility and Travel Education'] as $name) {
            DB::table('code_program_type')->updateOrInsert(['name' => $name], []);
        }
    }
}
