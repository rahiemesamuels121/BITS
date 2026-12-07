<?php

use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('members can apply for a programme only once and cannot overwrite the original details', function () {
    $member = User::factory()->for(Role::member())->create();
    $program = Program::factory()->create();
    $payload = ['program_id' => $program->id, 'FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => $member->email, 'PhoneNumber' => '5550100'];
    $signup = route('gpa.program-registration.store', ['program' => $program->id]);
    $this->actingAs($member)->post($signup, $payload)->assertRedirect()->assertSessionHas('gpa.status', 'Your programme registration has been saved.');

    $this->post($signup, [...$payload, 'FirstName' => 'Changed name'])->assertRedirect()
        ->assertSessionHas('gpa.status', 'You have already applied for this programme. Each member can apply only once.');

    $this->assertDatabaseCount('program_registrations', 1);
    expect(ProgramRegistration::sole()->details['FirstName'])->toBe('Jordan');
    $this->get(route('gpa.program-registration.create', ['program' => $program->id]))->assertOk()
        ->assertSeeText('You have already applied for this programme')->assertDontSee('name="FirstName"', false)->assertDontSeeText('Register Now');
    $this->get(route('gpa.program', $program))->assertOk()->assertSeeText('View your application');
});

test('the application limit is per member and programme', function () {
    $first = User::factory()->for(Role::member())->create();
    $second = User::factory()->for(Role::member())->create();
    $program = Program::factory()->create();
    $other = Program::factory()->create();
    $payload = ['program_id' => $program->id, 'FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => 'member@example.com', 'PhoneNumber' => '5550100'];

    $this->actingAs($first)->post(route('gpa.program-registration.store', ['program' => $program->id]), $payload)->assertRedirect();
    $this->post(route('gpa.program-registration.store', ['program' => $other->id]), [...$payload, 'program_id' => $other->id])->assertRedirect();
    $this->actingAs($second)->get(route('gpa.program-registration.create', ['program' => $program->id]))->assertOk()->assertSeeText('Register Now');
    $this->post(route('gpa.program-registration.store', ['program' => $program->id]), $payload)->assertRedirect()->assertSessionHas('gpa.status', 'Your programme registration has been saved.');

    $this->assertDatabaseCount('program_registrations', 3);
});

test('the database rejects duplicate member and programme pairs', function () {
    $registration = ProgramRegistration::factory()->create();

    expect(fn () => ProgramRegistration::factory()->create(['user_id' => $registration->user_id, 'program_id' => $registration->program_id]))
        ->toThrow(QueryException::class);
});
