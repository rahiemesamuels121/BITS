<?php

use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use App\Services\WorkTravelApplicationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('each application step is stored in its own table with a database generated id and parent reference', function () {
    $member = User::factory()->for(Role::member())->create();
    $answers = ['firstname' => 'Jordan', 'lastname' => 'Smith', 'university' => 'Caribbean University', 'academicyear' => 2,
        'emergency1name' => 'First Contact', 'emergency2name' => 'Second Contact', 'passportnumber' => 'PRIVATE-PASSPORT',
        'previousj1' => false, 'initials' => array_fill(0, 7, 'JS'), 'applicantsignature' => 'Jordan Smith', 'allacknowledgementsapproved' => true];
    $payment = ['AmountPaid' => 250.0, 'CurrencyCode' => 'USD', 'PaymentReference' => 'PRIVATE-PAYMENT'];

    $record = app(WorkTravelApplicationService::class)->create($member->id, 2027, $answers, $payment, 'private/receipt.png');

    foreach (['personal_details', 'university_details', 'programme_details', 'acknowledgements', 'payments', 'reviews'] as $step) {
        $this->assertDatabaseCount('work_travel_'.$step, 1);
        $this->assertDatabaseHas('work_travel_'.$step, ['application_id' => $record->id]);
        expect(DB::table('work_travel_'.$step)->value('id'))->toBeGreaterThan(0);
    }
    $this->assertDatabaseCount('work_travel_emergency_contacts', 2);
    $this->assertDatabaseHas('work_travel_emergency_contacts', ['application_id' => $record->id, 'contact_number' => 1]);
    $this->assertDatabaseHas('work_travel_emergency_contacts', ['application_id' => $record->id, 'contact_number' => 2]);
    expect($record->personalDetails->first_name)->toBe('Jordan');
    expect($record->universityDetails->academic_year)->toBe(2);
    expect($record->programmeDetails->previous_j1)->toBeFalse();
    expect($record->acknowledgements->initials)->toBe(array_fill(0, 7, 'JS'));
    expect($record->paymentDocument->amount_paid)->toEqual(250.0);
    expect($record->receiptPath())->toBe('private/receipt.png');
    expect(DB::table('work_travel_personal_details')->value('first_name'))->not->toContain('Jordan');
    expect(DB::table('work_travel_programme_details')->value('passport_number'))->not->toContain('PRIVATE-PASSPORT');
    expect(DB::table('payment_documents')->value('payment_reference'))->not->toContain('PRIVATE-PAYMENT');
    $this->assertDatabaseHas('work_travel_applications', ['id' => $record->id, 'application' => null, 'payment' => null, 'receipt_path' => null]);
    $record->load([...array_keys(WorkTravelApplication::APPLICATION_STEPS), 'paymentDetails', 'emergencyContacts', 'review']);
    expect($record->toJson())->not->toContain('Jordan')->not->toContain('PRIVATE-PASSPORT')->not->toContain('private/receipt.png');
});

test('existing encrypted applications migrate without losing answers payments receipts or progress and can be migrated twice safely', function () {
    $legacy = WorkTravelApplication::factory()->make(['application' => ['firstname' => 'Legacy Applicant', 'academicyear' => 3, 'emergency2phone' => '5550100', 'allacknowledgementsapproved' => true, 'receivedby' => 'Office', 'legacy_field' => ['retained' => true]],
        'payment' => ['AmountPaid' => 125.5, 'CurrencyCode' => 'USD', 'custom_reference' => 'Preserve me'], 'receipt_path' => 'private/existing.png']);
    $legacy->save();
    $originalApplication = $legacy->application;
    $originalPayment = $legacy->payment;
    $originalStages = $legacy->stages;
    $this->artisan('work-travel:split-steps')->expectsOutputToContain('Migrated 1 applications')->assertSuccessful();
    $this->artisan('work-travel:split-steps')->expectsOutputToContain('Migrated 0 applications')->assertSuccessful();

    $record = $legacy->fresh();
    expect($record->applicationData())->toMatchArray($originalApplication);
    expect($record->paymentData())->toMatchArray($originalPayment);
    expect($record->receiptPath())->toBe('private/existing.png');
    expect($record->stages)->toBe($originalStages);
    expect($record->review->submitted_at->timestamp)->toBe($record->created_at->timestamp);
    $this->assertDatabaseHas('work_travel_applications', ['id' => $record->id, 'application' => null, 'payment' => null, 'receipt_path' => null]);
    $this->assertDatabaseCount('work_travel_reviews', 1);
    $this->assertDatabaseCount('work_travel_emergency_contacts', 2);
});

test('a failed conversion rolls back new step rows and retains the original encrypted answers', function () {
    $legacy = WorkTravelApplication::factory()->make(['application' => ['firstname' => 'Preserved Applicant']]);
    $legacy->save();
    $legacy->universityDetails()->create(['university' => 'Existing data']);

    try {
        app(WorkTravelApplicationService::class)->saveSteps($legacy, $legacy->application, $legacy->payment, $legacy->receipt_path);
        $this->fail('A conflicting step should reject the conversion.');
    } catch (QueryException) {
        $this->assertDatabaseCount('work_travel_personal_details', 0);
        $this->assertDatabaseCount('work_travel_reviews', 0);
        expect($legacy->fresh()->application['firstname'])->toBe('Preserved Applicant');
        expect($legacy->fresh()->universityDetails->university)->toBe('Existing data');
    }
});

test('step tables reject orphan records and more than one record for the same application', function (bool $orphan) {
    $applicationId = $orphan ? 999999 : WorkTravelApplication::factory()->create()->id;

    $this->expectException(QueryException::class);
    DB::table('work_travel_personal_details')->insert(['application_id' => $applicationId]);
})->with(['missing parent' => true, 'duplicate step' => false]);

test('a parent application deletion removes all of its step rows', function () {
    $record = WorkTravelApplication::factory()->create();
    $record->delete();

    foreach (['personal_details', 'university_details', 'emergency_contacts', 'programme_details', 'acknowledgements', 'payments', 'reviews'] as $step) {
        $this->assertDatabaseMissing('work_travel_'.$step, ['application_id' => $record->id]);
    }
});
