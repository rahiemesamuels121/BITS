<?php

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkAndTravelProgram;
use App\Models\WorkTravelApplication;
use Database\Seeders\CodeWorkAndTravelApplicationStatusSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the status lookup includes application review and payment states without duplicating seed records', function () {
    $this->seed(CodeWorkAndTravelApplicationStatusSeeder::class);
    $this->seed(CodeWorkAndTravelApplicationStatusSeeder::class);

    $this->assertDatabaseCount('code_work_and_travel_application_status', 9);
    $this->assertDatabaseHas('code_work_and_travel_application_status', ['code' => 'registered', 'name' => 'Registered']);
    $this->assertDatabaseHas('code_work_and_travel_application_status', ['code' => 'submitted', 'name' => 'Submitted']);
    $this->assertDatabaseHas('code_work_and_travel_application_status', ['code' => 'pending_review', 'name' => 'Pending review']);
    $this->assertDatabaseHas('code_work_and_travel_application_status', ['code' => 'awaiting_registration_document', 'name' => 'Awaiting registration document']);
    $this->assertDatabaseHas('code_work_and_travel_application_status', ['code' => 'awaiting_program_fee_payment', 'name' => 'Awaiting program fee payment']);
    expect(WorkAndTravelProgram::where('year', 2027)->sole()->durationLabel())->toBe('12 months');
});

test('registration and final submission link the same application to the correct status', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $submitted = CodeWorkAndTravelApplicationStatus::where('code', 'submitted')->sole();
    $this->actingAs($member)->post(route('gpa.travel.register'), ['code_work_and_travel_application_status_id' => $submitted->id])->assertRedirect();
    $application = WorkTravelApplication::sole();
    expect($application->status->code)->toBe('registered');
    expect($application->status->applications->sole()->id)->toBe($application->id);

    $this->postJson(route('gpa.travel.store'), [
        'FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => $member->email,
        'initials' => array_fill(0, 7, 'JS'), 'applicant_signature' => 'Jordan Smith', 'signature_date' => '2026-12-04',
        'AmountPaid' => '250.00', 'CurrencyCode' => 'USD', 'PaymentReference' => 'REF123',
        'receipt' => UploadedFile::fake()->image('receipt.png'),
    ])->assertOk();

    $saved = WorkTravelApplication::sole();
    expect($saved->id)->toBe($application->id);
    expect($saved->status->code)->toBe('pending_review');
    expect($saved->code_work_and_travel_application_status_id)->toBe(CodeWorkAndTravelApplicationStatus::where('code', 'pending_review')->sole()->id);
    $this->get(route('gpa.account.work-travel'))->assertOk()->assertSeeText('Pending review');
    expect($saved->isSubmitted())->toBeTrue();
    $this->assertDatabaseCount('work_travel_reviews', 1);
});

test('submitted application factories receive pending review status', function () {
    $application = WorkTravelApplication::factory()->create();

    expect($application->status->code)->toBe('pending_review');
    expect($application->workAndTravelProgram->year)->toBe($application->year);
});

test('a referenced application status cannot be deleted', function () {
    $application = WorkTravelApplication::factory()->draft()->create();

    $this->expectException(QueryException::class);
    $application->status->delete();
});

test('applications cannot reference an unknown status', function () {
    $application = WorkTravelApplication::factory()->draft()->create();

    $this->expectException(QueryException::class);
    DB::table('work_travel_applications')->where('id', $application->id)->update(['code_work_and_travel_application_status_id' => 999999]);
});

test('status codes are unique', function () {
    $this->expectException(QueryException::class);
    CodeWorkAndTravelApplicationStatus::create(['code' => 'registered', 'name' => 'Duplicate']);
});

test('old submitted applications move to pending review without resetting later review states or registered drafts', function () {
    $this->seed(CodeWorkAndTravelApplicationStatusSeeder::class);
    $legacy = WorkTravelApplication::factory()->create();
    $progressed = WorkTravelApplication::factory()->create();
    $draft = WorkTravelApplication::factory()->draft()->create();
    $submitted = CodeWorkAndTravelApplicationStatus::where('code', 'submitted')->sole();
    $awaiting = CodeWorkAndTravelApplicationStatus::where('code', 'awaiting_registration_document')->sole();
    DB::table('work_travel_applications')->where('id', $legacy->id)->update(['code_work_and_travel_application_status_id' => $submitted->id]);
    DB::table('work_travel_applications')->where('id', $progressed->id)->update(['code_work_and_travel_application_status_id' => $awaiting->id]);
    $migration = require database_path('migrations/2026_12_04_144205_set_submitted_work_travel_applications_to_pending_review.php');

    $migration->up();

    expect($legacy->fresh()->status->code)->toBe('pending_review');
    expect($progressed->fresh()->status->code)->toBe('awaiting_registration_document');
    expect($draft->fresh()->status->code)->toBe('registered');
});
