<?php

use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admins save a programme start date and duration that members see on details and signup', function () {
    $admin = User::factory()->admin()->create();
    $category = DB::table('code_program_type')->insertGetId(['name' => 'Training']);
    $this->actingAs($admin)->post(route('admin.content.store', 'programmes'), ['id' => 999999, 'name' => 'Leadership training', 'code_program_type_id' => $category, 'starts_at' => '2027-02-15T09:30', 'duration' => 6, 'duration_unit' => 'weeks'])->assertRedirect();
    $program = Program::sole();
    expect($program->id)->not->toBe(999999);
    expect($program->starts_at->format('Y-m-d H:i'))->toBe('2027-02-15 09:30');
    expect($program->durationLabel())->toBe('6 weeks');
    $member = User::factory()->for(Role::member())->create();

    $this->actingAs($member)->get(route('gpa.program', $program))->assertOk()->assertSeeText('6 weeks')->assertSeeText('February 15, 2027');
    $response = $this->get(route('gpa.program-registration.create', ['program' => $program->id]))->assertOk();
    $response->assertSee('name="program_id" value="'.$program->id.'"', false)
        ->assertSee('id="programme-name" value="Leadership training" readonly', false)
        ->assertSeeTextInOrder(['Start date', '15 Feb 2027, 9:30 AM', 'Duration', '6 weeks'])
        ->assertDontSee('value="6 weeks"', false)->assertDontSee('value="15 Feb 2027, 9:30 AM"', false);
});

test('new programmes require a date a positive integer duration and a valid unit', function () {
    $admin = User::factory()->admin()->create();
    $category = DB::table('code_program_type')->insertGetId(['name' => 'Training']);
    $this->actingAs($admin)->post(route('admin.content.store', 'programmes'), ['name' => 'Incomplete', 'code_program_type_id' => $category])->assertSessionHasErrors(['starts_at', 'duration', 'duration_unit']);
    $this->post(route('admin.content.store', 'programmes'), ['name' => 'Invalid', 'code_program_type_id' => $category, 'starts_at' => 'not-a-date', 'duration' => 0, 'duration_unit' => 'years'])->assertSessionHasErrors(['starts_at', 'duration', 'duration_unit']);
    $this->assertDatabaseCount('programs', 0);
});

test('programme applications submit the programme id and ignore a forged programme name', function () {
    $member = User::factory()->for(Role::member())->create();
    $program = Program::factory()->create(['name' => 'Official programme']);
    $details = ['id' => 999999, 'program_id' => $program->id, 'ProgramName' => 'Forged programme', 'FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => $member->email, 'PhoneNumber' => '5550100'];

    $this->actingAs($member)->post(route('gpa.program-registration.store'), $details)->assertRedirectToRoute('gpa.program-registration.create', ['program' => $program->id]);

    $registration = ProgramRegistration::sole();
    expect($registration->id)->not->toBe(999999);
    expect($registration->program_id)->toBe($program->id);
    expect($registration->details)->not->toHaveKey('ProgramName')->not->toHaveKey('program_id');
    expect($program->fresh()->name)->toBe('Official programme');
});

test('programme signup rejects missing unknown or mismatched ids', function () {
    $member = User::factory()->for(Role::member())->create();
    $program = Program::factory()->create();
    $other = Program::factory()->create();
    $details = ['FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => $member->email, 'PhoneNumber' => '5550100'];

    $this->actingAs($member)->post(route('gpa.program-registration.store'), $details)->assertSessionHasErrors('program_id');
    $this->post(route('gpa.program-registration.store'), $details + ['program_id' => 999999])->assertSessionHasErrors('program_id');
    $this->post(route('gpa.program-registration.store', ['program' => $program->id]), $details + ['program_id' => $other->id])->assertSessionHasErrors('program_id');
    $this->assertDatabaseCount('program_registrations', 0);
});

test('legacy programmes without schedule metadata remain readable without invented dates', function () {
    $program = Program::factory()->create(['starts_at' => null, 'duration' => null]);

    $this->get(route('gpa.program', $program))->assertOk()->assertSeeText('To be confirmed');
});
