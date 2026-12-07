<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_profile_fields_are_saved_and_reset_tokens_are_hashed_and_hidden(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Jordan',
            'last_name' => 'Smith',
            'username' => 'jordan.smith',
        ]);

        $user->forceFill([
            'last_login' => '2026-12-02 10:30:00',
            'verified_status' => true,
            'forget_password_token' => 'a-random-password-reset-token',
        ])->save();

        $storedUser = $user->fresh();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'Jordan',
            'last_name' => 'Smith',
            'username' => 'jordan.smith',
        ]);
        $this->assertSame('2026-12-02 10:30:00', $storedUser->last_login->format('Y-m-d H:i:s'));
        $this->assertTrue($storedUser->verified_status);
        $this->assertTrue(Hash::check('a-random-password-reset-token', $storedUser->forget_password_token));
        $this->assertArrayNotHasKey('forget_password_token', $storedUser->toArray());
    }

    public function test_the_account_command_creates_a_user_with_a_hashed_password_and_role(): void
    {
        $this->seed(RoleSeeder::class);

        $this->artisan('user:create', ['--name' => 'Agency Owner', '--email' => 'OWNER@EXAMPLE.COM', '--role' => Role::AGENCY])
            ->expectsQuestion('Password (at least 12 characters)', 'a-strong-password')
            ->expectsQuestion('Confirm password', 'a-strong-password')
            ->expectsOutputToContain('User created: owner@example.com (Agency).')
            ->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.com')->sole();

        $this->assertTrue(Hash::check('a-strong-password', $user->password));
        $this->assertSame(Role::AGENCY, $user->role->code);
        $this->assertTrue($user->role->users->contains($user));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_the_account_command_requires_matching_password_confirmation(): void
    {
        $this->seed(RoleSeeder::class);

        $this->artisan('user:create', ['--name' => 'Admin', '--email' => 'admin@example.com', '--role' => Role::AGENCY])
            ->expectsQuestion('Password (at least 12 characters)', 'a-strong-password')
            ->expectsQuestion('Confirm password', 'a-different-password')
            ->expectsOutputToContain('confirmation does not match')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_account_command_does_not_overwrite_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);
        $originalPassword = $user->password;

        $this->artisan('user:create', ['--name' => 'Another Admin', '--email' => 'admin@example.com', '--role' => Role::ADMIN])
            ->expectsOutputToContain('email has already been taken')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_the_account_command_rejects_unknown_roles(): void
    {
        $this->artisan('user:create', ['--name' => 'Admin', '--email' => 'admin@example.com', '--role' => 'superuser'])
            ->expectsOutputToContain('selected role is invalid')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
