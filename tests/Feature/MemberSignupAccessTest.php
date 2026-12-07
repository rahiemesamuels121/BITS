<?php

use App\Models\Program;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('programme and service screens let guests browse and route signup through member middleware', function () {
    $program = Program::factory()->create();
    $service = Service::factory()->create(['description' => 'Practical support for your next step.']);

    $this->get(route('gpa.program', $program))->assertOk()->assertSeeText('Sign up for this programme')
        ->assertSee(route('gpa.program-registration.create', ['program' => $program->id]))->assertDontSee('data-gpa-registration-dialog');
    $this->get(route('gpa.service', $service))->assertOk()->assertSeeText($service->description)
        ->assertSee(route('gpa.service-registration.create', $service));
});

test('programme signup prompts for login and resumes the selected programme', function () {
    $program = Program::factory()->create();
    $member = User::factory()->for(Role::member())->create(['password' => 'member-password']);
    $signup = route('gpa.program-registration.create', ['program' => $program->id]);

    $response = $this->get($signup)->assertRedirectToRoute('gpa.account.login')->assertSessionHas('url.intended', $signup);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->get(route('gpa.account.login'))->assertOk()->assertSeeText('Please log in to sign up for this programme.');
    $this->post(route('gpa.account.authenticate'), ['username' => $member->email, 'password' => 'member-password'])->assertRedirect($signup);
    $this->get($signup)->assertOk()->assertSeeText($program->name);
});

test('service signup prompts for login and resumes the selected service', function () {
    $service = Service::factory()->create();
    $member = User::factory()->for(Role::member())->create(['password' => 'member-password']);
    $signup = route('gpa.service-registration.create', $service);

    $response = $this->get($signup)->assertRedirectToRoute('gpa.account.login')->assertSessionHas('url.intended', $signup);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->get(route('gpa.account.login'))->assertOk()->assertSeeText('Please log in to sign up for this service.');
    $this->post(route('gpa.account.authenticate'), ['username' => $member->email, 'password' => 'member-password'])->assertRedirect($signup);
    $this->get($signup)->assertOk()->assertSeeText($service->name);
});

test('guest POST requests cannot create registrations and preserve a GET signup destination', function () {
    $program = Program::factory()->create();
    $service = Service::factory()->create();

    $this->post(route('gpa.program-registration.store', ['program' => $program->id]), [])->assertRedirectToRoute('gpa.account.login')
        ->assertSessionHas('url.intended', route('gpa.program-registration.create', ['program' => $program->id]));
    $this->post(route('gpa.service-registration.store', $service), [])->assertRedirectToRoute('gpa.account.login')
        ->assertSessionHas('url.intended', route('gpa.service-registration.create', $service));
    $this->assertDatabaseCount('program_registrations', 0);
    $this->assertDatabaseCount('service_registrations', 0);
});

test('logged in members can go directly from detail screens to signup', function () {
    $member = User::factory()->for(Role::member())->create();
    $program = Program::factory()->create();
    $service = Service::factory()->create();

    $this->actingAs($member)->get(route('gpa.program-registration.create', ['program' => $program->id]))->assertOk();
    $this->get(route('gpa.service-registration.create', $service))->assertOk();
});
