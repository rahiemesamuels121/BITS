<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MemberContentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('public signup assigns database member role four regardless of supplied privileges', function () {
    $this->seed([RoleSeeder::class, MemberContentSeeder::class]);

    $this->post(route('gpa.account.store'), [
        'roleId' => 2, 'firstname' => 'Jordan', 'lastname' => 'Smith', 'email' => 'member@example.org', 'password' => 'member-password',
        'role_id' => 2, 'role' => Role::ADMIN, 'is_active' => false,
    ])->assertRedirectToRoute('login');

    $member = User::sole();
    expect($member->role_id)->toBe(4);
    expect($member->role->code)->toBe(Role::MEMBER);
    $this->assertDatabaseCount('clients', 0);
    $this->assertDatabaseMissing('users', ['role_id' => Role::where('code', Role::ADMIN)->sole()->id]);
});

test('public signup fails safely if role four is not configured as member', function () {
    $this->seed(RoleSeeder::class);
    Role::applicant();

    $this->post(route('gpa.account.store'), [
        'roleId' => 2, 'firstname' => 'Jordan', 'lastname' => 'Smith', 'email' => 'member@example.org', 'password' => 'member-password',
    ])->assertServiceUnavailable();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('clients', 0);
});

test('the account command cannot create administrators', function () {
    $this->seed(RoleSeeder::class);

    $this->artisan('user:create', ['--name' => 'Admin', '--email' => 'admin@example.org', '--role' => Role::ADMIN])->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

test('only administrators can create clients', function () {
    $this->seed([RoleSeeder::class, MemberContentSeeder::class]);
    $payload = ['name' => 'Client', 'email' => 'client@example.org', 'password' => 'client-password', 'password_confirmation' => 'client-password', 'is_active' => true];
    $this->post(route('clients.store'), $payload)->assertRedirectToRoute('admin.login');
    foreach ([Role::MEMBER, Role::STAFF, Role::AGENCY] as $code) {
        $user = User::factory()->for(Role::where('code', $code)->sole())->create();
        $this->actingAs($user)->post(route('clients.store'), $payload)->assertForbidden();
    }
    $this->assertDatabaseMissing('users', ['email' => 'client@example.org']);
    $this->assertDatabaseCount('clients', 0);
});
