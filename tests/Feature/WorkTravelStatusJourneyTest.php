<?php

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the member dashboard and progress page use ordered lookup statuses rather than legacy stage JSON', function () {
    $member = User::factory()->for(Role::member())->create();
    $stages = array_map(fn (array $stage): array => array_replace($stage, ['statuscode' => 'COMPLETED']), WorkTravelApplication::initialStages());
    $application = WorkTravelApplication::factory()->for($member, 'user')->create(['stages' => $stages]);
    $pending = CodeWorkAndTravelApplicationStatus::where('code', 'pending_review')->sole();
    $pending->update(['name' => 'Review team checking', 'description' => 'Your documents are with the review team.']);

    $journey = $application->fresh()->statusJourney(CodeWorkAndTravelApplicationStatus::workflow());

    expect($journey['completed'])->toBe(0);
    expect($journey['total'])->toBe(8);
    expect($journey['current']->code)->toBe('pending_review');
    expect($journey['next']->code)->toBe('registered');
    foreach (['gpa.account.dashboard', 'gpa.account.work-travel', 'gpa.travel.progress'] as $route) {
        $this->actingAs($member)->get(route($route))->assertOk()->assertSeeText('Review team checking')
            ->assertSeeText('Your documents are with the review team.')->assertSeeText('0 of 8 steps completed')
            ->assertSee('aria-current="step"', false)->assertSeeText('Next step');
    }
});

test('admin confirmation and sequential status updates move the current step without allowing skipped steps', function () {
    $application = WorkTravelApplication::factory()->create();
    $admin = User::factory()->admin()->create();
    $registered = CodeWorkAndTravelApplicationStatus::where('code', 'registered')->sole();
    $document = CodeWorkAndTravelApplicationStatus::where('code', 'awaiting_registration_document')->sole();
    $fee = CodeWorkAndTravelApplicationStatus::where('code', 'awaiting_program_fee_payment')->sole();
    $this->actingAs($admin)->post(route('admin.travel.status', $application), ['status_id' => $registered->id])->assertUnprocessable();
    $this->post(route('admin.travel.confirm', $application))->assertRedirect();

    $this->post(route('admin.travel.status', $application), ['status_id' => $fee->id])->assertUnprocessable();
    expect($application->fresh()->status->code)->toBe('registered');
    $this->post(route('admin.travel.status', $application), ['status_id' => $document->id])->assertRedirectToRoute('admin.travel.show', $application);

    $journey = $application->fresh()->statusJourney(CodeWorkAndTravelApplicationStatus::workflow());
    expect($journey['current']->code)->toBe('awaiting_registration_document');
    expect($journey['next']->code)->toBe('awaiting_program_fee_payment');
    expect($journey['completed'])->toBe(2);
    expect($journey['percentage'])->toBe(25);
    $this->post(route('admin.travel.status', $application), ['status_id' => $registered->id])->assertUnprocessable();
    $this->post(route('admin.travel.status', $application), ['status_id' => $fee->id])->assertRedirect();
    expect($application->fresh()->statusJourney(CodeWorkAndTravelApplicationStatus::workflow())['next']->code)->toBe('interview_placement');
});

test('new ordered lookup entries automatically appear as the next workflow step', function () {
    $application = WorkTravelApplication::factory()->create();
    $newStatus = CodeWorkAndTravelApplicationStatus::factory()->create(['code' => 'final_checks', 'name' => 'Final checks', 'sort_order' => 45, 'description' => 'GPA is completing the final checks.']);
    $application->status()->associate(CodeWorkAndTravelApplicationStatus::where('code', 'awaiting_program_fee_payment')->sole());
    $application->save();

    $journey = $application->statusJourney(CodeWorkAndTravelApplicationStatus::workflow());

    expect($journey['total'])->toBe(9);
    expect($journey['next']->id)->toBe($newStatus->id);
});

test('draft applications show the form as the current action without marking review complete', function () {
    $member = User::factory()->for(Role::member())->create();
    $application = WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $journey = $application->statusJourney(CodeWorkAndTravelApplicationStatus::workflow());
    expect($journey['completed'])->toBe(0);
    expect($journey['current'])->toBeNull();
    expect($journey['next']->code)->toBe('pending_review');
    $this->actingAs($member)->get(route('gpa.travel.progress'))->assertOk()->assertSeeText('Complete your application form')->assertDontSee('aria-current="step"', false);
});

test('members and guests cannot change application status', function () {
    $member = User::factory()->for(Role::member())->create();
    $application = WorkTravelApplication::factory()->for($member, 'user')->create();
    $status = CodeWorkAndTravelApplicationStatus::where('code', 'registered')->sole();
    $this->post(route('admin.travel.status', $application), ['status_id' => $status->id])->assertRedirectToRoute('admin.login');
    $this->actingAs($member)->post(route('admin.travel.status', $application), ['status_id' => $status->id])->assertForbidden();
    expect($application->fresh()->status->code)->toBe('pending_review');
});
