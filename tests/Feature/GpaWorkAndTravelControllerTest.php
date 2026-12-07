<?php

use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the travel wizard remains public but requires a local member to submit', function () {
    Http::preventStrayRequests();
    $this->get(route('gpa.travel.create'))->assertOk()->assertSeeText('Summer Work and Travel Registration 2027')->assertSeeText('Log in to submit');
    $this->postJson(route('gpa.travel.store'), [])->assertUnauthorized();
    Http::assertNothingSent();
});

test('local travel submission requires all acknowledgements and a private receipt', function () {
    $user = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->draft()->for($user, 'user')->create();
    $this->actingAs($user)->postJson(route('gpa.travel.store'), [])->assertUnprocessable()
        ->assertJsonValidationErrors(['initials', 'receipt', 'applicant_signature', 'FirstName', 'LastName', 'Email']);
    $this->assertDatabaseCount('work_travel_reviews', 0);
});

test('travel start sends local members to the correct application step', function () {
    $user = User::factory()->for(Role::member())->create();
    $this->actingAs($user)->get(route('gpa.travel.start'))->assertRedirectToRoute('gpa.travel.information');
    WorkTravelApplication::factory()->for($user, 'user')->create();
    $this->get(route('gpa.travel.start'))->assertRedirectToRoute('gpa.travel.review');
});

test('application progress shows locally saved stages and exports an owner-only PDF', function () {
    $user = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->for($user, 'user')->create(['application' => ['firstname' => 'Jordan', 'lastname' => 'Smith', 'dateofbirth' => '2000-12-02', 'allacknowledgementsapproved' => true]]);
    Http::preventStrayRequests();

    $this->actingAs($user)->get(route('gpa.travel.progress'))->assertOk()->assertSeeText('Application Journey')->assertSeeText('View Application');
    $this->get(route('gpa.travel.review'))->assertOk()->assertSeeText('02 Dec 2000')->assertSeeText('Acknowledgements Approved');
    $pdf = $this->get(route('gpa.travel.download'));
    $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF-1.4')->toContain('Jordan Smith');
    expect($pdf->headers->get('Cache-Control'))->toContain('no-store');
    Http::assertNothingSent();
});

test('nonmember accounts cannot fetch private travel data', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('gpa.travel.download'))->assertForbidden();
    $this->get(route('gpa.travel.review'))->assertForbidden();
});

test('legacy tokens do not authorize any travel operations', function () {
    $this->withSession(['gpa.account' => ['id' => 42, 'role' => '2', 'expires_at' => PHP_INT_MAX], 'gpa.token' => 'legacy-token'])
        ->get(route('gpa.travel.download'))->assertRedirectToRoute('gpa.account.login');
    $this->assertGuest();
});
