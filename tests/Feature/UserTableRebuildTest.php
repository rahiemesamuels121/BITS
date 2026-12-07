<?php

use App\Models\Contract;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('rebuilding users removes linked account data and retains roles and contracts', function () {
    $this->seed(RoleSeeder::class);
    $role = Role::query()->where('code', Role::ADMIN)->firstOrFail();
    $user = User::factory()->for($role)->create();
    $form = $user->forms()->create(['title' => 'Old form', 'slug' => 'old-form']);
    $version = $form->versions()->create([
        'version_number' => 1,
        'schema_json' => [],
        'settings_json' => [],
        'published_by' => $user->id,
        'published_at' => now(),
        'created_at' => now(),
    ]);
    $form->forceFill(['current_published_version_id' => $version->id])->save();
    DB::table('form_submissions')->insert([
        'form_id' => $form->id,
        'form_version_id' => $version->id,
        'user_id' => $user->id,
        'data' => '{}',
        'submitted_at' => now(),
    ]);
    $contract = Contract::factory()->create(['form_id' => $form->id]);
    $contract->clients()->attach($user);

    $migration = require database_path('migrations/2026_12_02_193658_rebuild_users_table_with_role_constraint.php');
    $migration->up();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('forms', 0);
    $this->assertDatabaseCount('form_versions', 0);
    $this->assertDatabaseCount('form_submissions', 0);
    $this->assertDatabaseCount('contract_user', 0);
    $this->assertModelExists($role);
    $this->assertDatabaseHas('contracts', ['id' => $contract->id, 'form_id' => null]);

    $newUser = User::factory()->for($role)->make([
        'first_name' => 'Jordan',
        'last_name' => 'Smith',
        'username' => 'jordan.smith',
    ]);
    unset($newUser->telephone, $newUser->address);
    $newUser->save();
    $this->assertSame($role->id, $newUser->fresh()->role->id);
    $this->assertDatabaseHas('users', ['id' => $newUser->id, 'username' => 'jordan.smith']);
});

test('roles assigned to users cannot be deleted', function () {
    $this->seed(RoleSeeder::class);
    $role = Role::query()->where('code', Role::ADMIN)->firstOrFail();
    User::factory()->for($role)->create();

    $this->expectException(QueryException::class);

    $role->delete();
});
