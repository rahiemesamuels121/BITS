<?php

use App\Models\Role;
use App\Models\User;
use App\Models\WorkAndTravelProgram;
use App\Models\WorkTravelApplication;
use Database\Seeders\WorkAndTravelProgramSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the Work and Travel intake stores the confirmed schedule and is not duplicated by seeding', function () {
    $this->seed(WorkAndTravelProgramSeeder::class);
    $this->seed(WorkAndTravelProgramSeeder::class);

    $intake = WorkAndTravelProgram::sole();
    expect($intake->name)->toBe('Work & Travel 2027');
    expect($intake->year)->toBe(2027);
    expect($intake->starts_at->format('Y-m-d'))->toBe('2027-07-01');
    expect($intake->durationLabel())->toBe('12 months');
    $member = User::factory()->for(Role::member())->create();
    $this->actingAs($member)->get(route('gpa.account.dashboard'))->assertOk()->assertSeeText('1 July 2027')->assertSeeText('12 months');
});

test('registration links to the configured season and ignores an intake id supplied by the browser', function () {
    $member = User::factory()->for(Role::member())->create();
    $otherIntake = WorkAndTravelProgram::factory()->create();

    $this->actingAs($member)->post(route('gpa.travel.register'), ['work_and_travel_program_id' => $otherIntake->id])->assertRedirectToRoute('gpa.account.travel-application');

    $application = WorkTravelApplication::sole();
    expect($application->workAndTravelProgram->year)->toBe((int) config('gpa.application_year'));
    expect($application->work_and_travel_program_id)->not->toBe($otherIntake->id);
    expect($application->workAndTravelProgram->applications->sole()->id)->toBe($application->id);
    $this->assertDatabaseCount('programs', 0);
});

test('an application cannot reference an intake from a different year', function () {
    $otherIntake = WorkAndTravelProgram::factory()->create();

    $this->expectException(LogicException::class);
    WorkTravelApplication::factory()->draft()->for($otherIntake, 'workAndTravelProgram')->create(['year' => 2027]);
});

test('intakes referenced by applications cannot be deleted', function () {
    $application = WorkTravelApplication::factory()->draft()->create();

    $this->expectException(QueryException::class);
    $application->workAndTravelProgram->delete();
});

test('the database rejects nonexistent intake references', function () {
    $application = WorkTravelApplication::factory()->draft()->create();

    $this->expectException(QueryException::class);
    DB::table('work_travel_applications')->where('id', $application->id)->update(['work_and_travel_program_id' => 999999]);
});

test('each intake year is unique in the database', function () {
    $this->expectException(QueryException::class);
    WorkAndTravelProgram::create(['name' => 'Duplicate', 'year' => 2027]);
});

test('the migration links existing applications without changing their answers or step ids', function () {
    $originalConnection = DB::getDefaultConnection();
    config(['database.connections.intake_migration' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:', 'url' => null])]);
    DB::setDefaultConnection('intake_migration');
    try {
        Artisan::call('migrate', ['--database' => 'intake_migration', '--no-interaction' => true]);
        $application = WorkTravelApplication::factory()->create();
        $draft = WorkTravelApplication::factory()->draft()->create();
        $answers = $application->applicationData();
        $personalId = $application->personalDetails->id;
        $migration = require database_path('migrations/2026_12_04_140141_create_code_work_and_travel_application_table.php');
        $statusMigration = require database_path('migrations/2026_12_04_140745_create_code_work_and_travel_application_status_table.php');
        $programMigration = require database_path('migrations/2026_12_04_141956_create_separate_work_and_travel_programs_table.php');
        $programMigration->down();
        $statusMigration->down();
        $migration->down();

        $migration->up();
        $statusMigration->up();
        $programMigration->up();
        $pendingReviewMigration = require database_path('migrations/2026_12_04_144205_set_submitted_work_travel_applications_to_pending_review.php');
        $pendingReviewMigration->up();
        $workflowMigration = require database_path('migrations/2026_12_04_145234_add_workflow_fields_to_work_travel_application_statuses.php');
        $workflowMigration->up();

        $updated = $application->fresh();
        expect($updated->workAndTravelProgram->year)->toBe($application->year);
        expect($updated->applicationData())->toBe($answers);
        expect($updated->personalDetails->id)->toBe($personalId);
        expect($updated->user_id)->toBe($application->user_id);
        expect($updated->isSubmitted())->toBeTrue();
        expect($updated->status->code)->toBe('pending_review');
        expect($draft->fresh()->status->code)->toBe('registered');
    } finally {
        DB::setDefaultConnection($originalConnection);
        DB::purge('intake_migration');
    }
});
