<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->whereHas('role', fn ($query) => $query->where('code', Role::AGENCY))
            ->whereDoesntHave('clientAccount')->eachById(function (User $user): void {
                Client::syncAccount($user);
            });
    }
}
