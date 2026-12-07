<?php

use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function localTravelSubmission(): array
{
    return ['FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => 'jordan@example.com', 'PassportNumber' => 'PRIVATE123',
        'initials' => array_fill(0, 7, 'JS'), 'applicant_signature' => 'Jordan Smith', 'signature_date' => '2026-12-03',
        'AmountPaid' => '250.00', 'CurrencyCode' => 'USD', 'PaymentReference' => 'REF123',
        'receipt' => UploadedFile::fake()->image('receipt.png'), 'ReceivedBy' => 'Forged staff', 'user_id' => 999,
    ];
}

test('travel applications and private receipts are stored locally with encrypted personal data', function () {
    Storage::fake('local');
    Http::preventStrayRequests();
    $member = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->draft()->for($member, 'user')->create();

    $this->actingAs($member)->postJson(route('gpa.travel.store'), localTravelSubmission())->assertOk();

    $record = WorkTravelApplication::sole();
    expect($record->user_id)->toBe($member->id);
    expect($record->applicationData()['passportnumber'])->toBe('PRIVATE123');
    expect($record->applicationData())->not->toHaveKey('receivedby');
    expect(DB::table('work_travel_programme_details')->value('passport_number'))->not->toContain('PRIVATE123');
    expect($record->toArray())->not->toHaveKeys(['application', 'payment', 'receipt_path']);
    Storage::disk('local')->assertExists($record->receiptPath());
    Http::assertNothingSent();
});

test('duplicate travel submissions are rejected without storing another receipt', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $this->actingAs($member)->postJson(route('gpa.travel.store'), localTravelSubmission())->assertOk();

    $this->postJson(route('gpa.travel.store'), localTravelSubmission())->assertConflict();

    $this->assertDatabaseCount('work_travel_applications', 1);
    expect(Storage::disk('local')->allFiles())->toHaveCount(1);
});

test('members can review download and track only their own travel application', function () {
    $member = User::factory()->for(Role::member())->create();
    $other = WorkTravelApplication::factory()->create(['application' => ['firstname' => 'Private Other Person']]);
    WorkTravelApplication::factory()->for($member, 'user')->create(['application' => ['firstname' => 'Jordan', 'lastname' => 'Smith']]);

    $this->actingAs($member)->get(route('gpa.travel.review'))->assertOk()->assertSeeText('Jordan')->assertDontSeeText('Private Other Person');
    $this->get(route('gpa.travel.download'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('gpa.travel.progress'))->assertOk()->assertSeeText('Pending review')->assertSeeText('0 of 8 steps completed');
    $this->get(route('admin.travel.receipt', $other))->assertForbidden();
});

test('members without an application cannot retrieve another members application', function () {
    WorkTravelApplication::factory()->create();
    $member = User::factory()->for(Role::member())->create();

    $this->actingAs($member)->get(route('gpa.travel.review'))->assertNotFound();
    $this->get(route('gpa.travel.download'))->assertNotFound();
    $this->get(route('gpa.travel.progress'))->assertOk()->assertSeeText('No Active Application');
});

test('invalid travel acknowledgements and receipts do not create records or files', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $payload = localTravelSubmission();
    $payload['initials'] = ['JS'];
    $payload['receipt'] = UploadedFile::fake()->create('receipt.exe', 20, 'application/octet-stream');
    $payload['DepartureDate'] = '2027-06-01';
    $payload['ReturnDate'] = '2027-05-01';

    $this->actingAs($member)->postJson(route('gpa.travel.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors(['initials', 'receipt', 'ReturnDate']);

    $this->assertDatabaseCount('work_travel_applications', 1);
    $this->assertDatabaseCount('work_travel_reviews', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('only admins can update application stages and retrieve payment receipts', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $record = WorkTravelApplication::factory()->for($member, 'user')->create();
    Storage::disk('local')->put($record->receiptPath(), 'receipt-content');
    $this->actingAs($member)->patch(route('admin.travel.update', $record), ['stage' => 'VISA_PROCESSING', 'status' => 'COMPLETED'])->assertForbidden();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.travel.confirm', $record))->assertRedirect();
    $this->patch(route('admin.travel.update', $record), ['stage' => 'VISA_PROCESSING', 'status' => 'IN_PROGRESS', 'notes' => 'Interview scheduled.'])->assertRedirect();

    expect(collect($record->fresh()->stages)->firstWhere('stagecode', 'VISA_PROCESSING')['statuscode'])->toBe('IN_PROGRESS');
    $this->get(route('admin.travel.receipt', $record))->assertOk()->assertDownload('payment-receipt.png');
    $this->get(route('admin.travel.show', $record))->assertOk()->assertSeeText($member->name);
    $this->patch(route('admin.travel.update', $record), ['stage' => 'UNKNOWN', 'status' => 'APPROVED'])->assertSessionHasErrors(['stage', 'status']);
});
