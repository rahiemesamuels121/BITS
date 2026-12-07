<?php

use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkAndTravelProgram;
use App\Models\WorkTravelApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('Work and Travel programmes have the programme columns plus year in a separate table', function () {
    $expectedColumns = Schema::getColumnListing('programs');
    $expectedColumns[] = 'year';
    $actualColumns = Schema::getColumnListing('work_and_travel_programs');
    sort($expectedColumns);
    sort($actualColumns);
    expect($actualColumns)->toBe($expectedColumns);

    $program = WorkAndTravelProgram::where('year', 2027)->sole();
    expect($program->starts_at->format('Y-m-d'))->toBe('2027-07-01');
    expect($program->duration)->toBe(12);
    expect($program->duration_unit)->toBe('months');
    expect($program->code_program_type_id)->toBeGreaterThan(0);
    $this->assertDatabaseCount('programs', 0);
});

test('Work and Travel programmes store descriptions categories and durations independently', function () {
    $ordinary = Program::factory()->create(['name' => 'Ordinary programme']);
    $travel = WorkAndTravelProgram::factory()->create(['name' => 'Work & Travel 2028', 'description' => 'A separate programme.', 'year' => 2028, 'duration' => 6, 'duration_unit' => 'weeks']);

    expect($travel->durationLabel())->toBe('6 weeks');
    $this->assertDatabaseHas('work_and_travel_programs', ['id' => $travel->id, 'description' => 'A separate programme.', 'year' => 2028]);
    $this->assertDatabaseMissing('programs', ['name' => 'Work & Travel 2028']);
    $this->assertModelExists($ordinary);
});

test('the dashboard shows the members own Work and Travel registrations across seasons', function () {
    $member = User::factory()->for(Role::member())->create();
    $current = WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $previous = WorkTravelApplication::factory()->for($member, 'user')->create(['year' => 2026]);
    WorkAndTravelProgram::factory()->create(['name' => 'Private other programme', 'year' => 2031]);
    $other = WorkTravelApplication::factory()->create(['year' => 2031]);

    $this->actingAs($member)->get(route('gpa.account.dashboard'))->assertOk()->assertSeeText('My Work & Travel')
        ->assertSeeText('Work & Travel 2027')->assertSeeText('Work & Travel 2026')
        ->assertSeeText('Complete application form')->assertSeeText('Go to Work & Travel')
        ->assertDontSeeText('Private other programme')->assertDontSeeText('Application #'.$other->id)
        ->assertViewHas('workTravelApplications', fn ($applications) => $applications->pluck('id')->all() === [$current->id, $previous->id]);
    $this->get(route('gpa.account.work-travel'))->assertOk()->assertSeeText('12 months')
        ->assertSee('application-status-steps')->assertSeeText('Previous season');
});
