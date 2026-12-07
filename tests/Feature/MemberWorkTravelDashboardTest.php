<?php

use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('Work and Travel registration creates a dedicated application and unlocks its form without any programme record', function () {
    $member = User::factory()->for(Role::member())->create();
    $this->actingAs($member)->get(route('gpa.account.dashboard'))->assertOk()->assertSeeText('Register for Work & Travel')->assertDontSeeText('Complete application form');
    $this->post(route('gpa.travel.register'), ['user_id' => 999, 'year' => 1999])->assertRedirectToRoute('gpa.account.travel-application');
    $record = WorkTravelApplication::sole();
    expect($record->user_id)->toBe($member->id);
    expect($record->year)->toBe((int) config('gpa.application_year'));
    expect($record->isSubmitted())->toBeFalse();
    $this->assertDatabaseCount('programs', 0);
    $this->assertDatabaseCount('program_registrations', 0);
    $this->assertDatabaseCount('work_travel_reviews', 0);
    $this->post(route('gpa.travel.register'))->assertRedirectToRoute('gpa.account.travel-application');
    $this->assertDatabaseCount('work_travel_applications', 1);
    $this->get(route('gpa.account.dashboard'))->assertOk()->assertSeeText('Complete application form')->assertSeeText('Go to Work & Travel')->assertSee(route('gpa.account.work-travel'));
    $this->get(route('gpa.account.work-travel'))->assertOk()->assertSee(route('gpa.account.travel-application'));
    $this->get(route('gpa.account.travel-application'))->assertOk()->assertSeeText('MEMBER WORKSPACE')->assertSee('name="FirstName"', false);
    $this->get(route('gpa.travel.start'))->assertRedirectToRoute('gpa.account.travel-application');
});

test('ordinary programme registrations and other members applications do not unlock the form', function () {
    $member = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->draft()->create();
    ProgramRegistration::factory()->for($member, 'user')->create();

    $this->actingAs($member)->get(route('gpa.account.dashboard'))->assertOk()->assertDontSeeText('Complete application form');
    $this->get(route('gpa.account.travel-application'))->assertForbidden();
    $this->postJson(route('gpa.travel.store'), [])->assertForbidden();
});

test('submitted work travel applications show a compact dashboard summary linked to the full work travel section', function () {
    $member = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->for($member, 'user')->create(['year' => config('gpa.application_year')]);

    $this->actingAs($member)->get(route('gpa.account.dashboard'))->assertOk()->assertSeeText('Pending review')
        ->assertSeeText('Go to Work & Travel')->assertSee(route('gpa.account.work-travel'))->assertDontSee('application-status-steps')->assertDontSeeText('Complete application form');
    $this->get(route('gpa.account.work-travel'))->assertOk()->assertSeeText('View application')->assertSeeText('Track progress')->assertSee('application-status-steps');
    $this->get(route('gpa.account.travel-application'))->assertRedirectToRoute('gpa.travel.review');
    $this->post(route('gpa.travel.register'))->assertRedirectToRoute('gpa.account.travel-application');
    $this->assertDatabaseCount('work_travel_applications', 1);
});

test('guests and nonmembers cannot register or open the member application form', function () {
    $this->get(route('gpa.account.travel-application'))->assertRedirectToRoute('gpa.account.login');
    $this->post(route('gpa.travel.register'))->assertRedirectToRoute('gpa.account.login');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('gpa.account.travel-application'))->assertForbidden();
    $this->post(route('gpa.travel.register'))->assertForbidden();
    $this->assertDatabaseCount('work_travel_applications', 0);
});

test('former Work and Travel catalogue registrations move into the dedicated table without losing their details', function (bool $submitted) {
    $member = User::factory()->for(Role::member())->create();
    $existing = $submitted ? WorkTravelApplication::factory()->for($member, 'user')->create(['application' => ['firstname' => 'Preserved applicant']]) : null;
    $program = Program::factory()->create(['name' => 'Work & Travel '.config('gpa.application_year'), 'duration' => 12, 'duration_unit' => 'months']);
    ProgramRegistration::factory()->for($member, 'user')->for($program)->create(['details' => ['Email' => 'saved@example.org']]);
    $other = Program::factory()->create();

    $this->artisan('work-travel:import-registrations', ['program' => $program->id])->expectsOutputToContain('Moved 1 registrations')->assertSuccessful();

    $record = WorkTravelApplication::sole();
    expect($record->user_id)->toBe($member->id);
    expect($record->registration_details['details']['Email'])->toBe('saved@example.org');
    expect($record->registration_details['programme']['duration'])->toBe(12);
    expect($record->isSubmitted())->toBe($submitted);
    if ($existing) {
        expect($record->id)->toBe($existing->id);
        expect($record->applicationData()['firstname'])->toBe('Preserved applicant');
    }
    $this->assertDatabaseMissing('programs', ['id' => $program->id]);
    $this->assertModelExists($other);
    $this->assertDatabaseCount('program_registrations', 0);
})->with(['registered only' => false, 'already submitted' => true]);

test('ordinary programmes cannot be removed through the Work and Travel import', function () {
    $program = Program::factory()->create(['name' => 'Ordinary training']);
    $this->artisan('work-travel:import-registrations', ['program' => $program->id])->assertFailed();
    $this->assertModelExists($program);
});

test('Work and Travel registration requires the member contact details before creating an application', function () {
    $member = User::factory()->for(Role::member())->create(['telephone' => null, 'address' => null]);

    $this->actingAs($member)->post(route('gpa.travel.register'))->assertRedirectToRoute('gpa.account.profile');
    $this->assertDatabaseCount('work_travel_applications', 0);
    $this->patch(route('gpa.account.profile.update'), ['telephone' => '5550100', 'address' => 'Kingston'])->assertRedirectToRoute('gpa.travel.information');
    $this->post(route('gpa.travel.register'))->assertRedirectToRoute('gpa.account.travel-application');
    $this->assertDatabaseCount('work_travel_applications', 1);
});

test('admins can view registered applicants but cannot process or download unsubmitted receipts', function () {
    $application = WorkTravelApplication::factory()->draft()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.travel.index'))->assertOk()->assertSeeText('Registered');
    $this->get(route('admin.travel.show', $application))->assertOk()->assertSeeText('has not submitted their application yet');
    $this->get(route('admin.travel.receipt', $application))->assertNotFound();
    $this->patch(route('admin.travel.update', $application), ['stage' => 'REGISTRATION', 'status' => 'COMPLETED'])->assertUnprocessable();
});

test('the member sidebar opens a dedicated Work and Travel page with only their own applications', function () {
    $member = User::factory()->for(Role::member())->create();
    $own = WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $other = WorkTravelApplication::factory()->create();
    $this->actingAs($member)->get(route('gpa.account.dashboard'))->assertOk()->assertSee(route('gpa.account.work-travel'));

    $response = $this->get(route('gpa.account.work-travel'))->assertOk()->assertViewIs('gpa.member-work-travel')
        ->assertSeeText('My Work & Travel')->assertSeeText('Complete application form')
        ->assertSeeText('Application #'.$own->id)->assertDontSeeText('Application #'.$other->id)
        ->assertViewHas('workTravelApplications', fn ($applications) => $applications->pluck('id')->all() === [$own->id]);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('the Work and Travel member page offers registration to members without applications and excludes nonmembers', function () {
    $this->get(route('gpa.account.work-travel'))->assertRedirectToRoute('gpa.account.login');
    $member = User::factory()->for(Role::member())->create();
    $this->actingAs($member)->get(route('gpa.account.work-travel'))->assertOk()->assertSeeText('Register for Work & Travel')->assertDontSeeText('Complete application form');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('gpa.account.work-travel'))->assertForbidden();
});
