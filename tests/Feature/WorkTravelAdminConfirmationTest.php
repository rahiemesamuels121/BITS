<?php

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use Database\Seeders\CodeWorkAndTravelApplicationStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admins confirm a pending submission and record their identity and confirmation time', function () {
    $this->freezeTime();
    $member = User::factory()->for(Role::member())->create();
    $application = WorkTravelApplication::factory()->for($member, 'user')->create();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSeeText('Work & Travel awaiting confirmation')->assertSee(route('admin.travel.show', $application));
    $this->get(route('admin.travel.show', $application))->assertOk()->assertSeeText('Confirm application');

    $this->post(route('admin.travel.confirm', $application), ['confirmed_by_id' => $application->user_id, 'confirmed_at' => '2000-01-01'])
        ->assertRedirectToRoute('admin.travel.show', $application);

    $saved = $application->fresh();
    expect($saved->status->code)->toBe('registered');
    expect($saved->isSubmitted())->toBeTrue();
    expect($saved->confirmed_by_id)->toBe($admin->id);
    expect($saved->confirmed_at->timestamp)->toBe(now()->timestamp);
    $this->get(route('admin.travel.show', $application))->assertOk()->assertSeeText('Confirmed by '.$admin->name)->assertDontSeeText('Confirm application');
    $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('pendingTravelCount', 0);
    $this->actingAs($application->user)->get(route('gpa.account.work-travel'))->assertOk()->assertSeeText('Your registration has been confirmed by GPA.');
});

test('repeated confirmation preserves the original admin and timestamp', function () {
    $this->freezeTime();
    $application = WorkTravelApplication::factory()->create();
    $originalAdmin = User::factory()->admin()->create();
    $this->actingAs($originalAdmin)->post(route('admin.travel.confirm', $application))->assertRedirect();
    $confirmedAt = $application->fresh()->confirmed_at;
    $otherAdmin = User::factory()->admin()->create();
    $this->travel(1)->hour();

    $this->actingAs($otherAdmin)->post(route('admin.travel.confirm', $application))->assertRedirect();

    expect($application->fresh()->confirmed_by_id)->toBe($originalAdmin->id);
    expect($application->fresh()->confirmed_at->equalTo($confirmedAt))->toBeTrue();
});

test('drafts cannot be confirmed and pending submissions cannot be processed before confirmation', function () {
    $draft = WorkTravelApplication::factory()->draft()->create();
    $pending = WorkTravelApplication::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.travel.confirm', $draft))->assertUnprocessable();
    $this->patch(route('admin.travel.update', $pending), ['stage' => 'VISA_PROCESSING', 'status' => 'COMPLETED'])->assertUnprocessable();

    expect($draft->fresh()->confirmed_at)->toBeNull();
    expect($pending->fresh()->confirmed_at)->toBeNull();
    expect($pending->fresh()->stages)->toBe($pending->stages);
});

test('applications in later review states cannot be confirmed through a stale action', function () {
    $this->seed(CodeWorkAndTravelApplicationStatusSeeder::class);
    $application = WorkTravelApplication::factory()->create();
    $awaiting = CodeWorkAndTravelApplicationStatus::where('code', 'awaiting_program_fee_payment')->sole();
    DB::table('work_travel_applications')->where('id', $application->id)->update(['code_work_and_travel_application_status_id' => $awaiting->id]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.travel.confirm', $application))->assertUnprocessable();

    expect($application->fresh()->status->code)->toBe('awaiting_program_fee_payment');
    expect($application->fresh()->confirmed_at)->toBeNull();
});

test('guests and nonadmins cannot confirm applications', function (string $roleCode) {
    $application = WorkTravelApplication::factory()->create();
    $this->post(route('admin.travel.confirm', $application))->assertRedirectToRoute('admin.login');
    $role = Role::firstOrCreate(['code' => $roleCode], ['name' => ucfirst($roleCode)]);
    $user = User::factory()->for($role)->create();

    $this->actingAs($user)->post(route('admin.travel.confirm', $application))->assertForbidden();

    expect($application->fresh()->confirmed_by_id)->toBeNull();
    expect($application->fresh()->status->code)->toBe('pending_review');
})->with([Role::MEMBER, Role::STAFF, Role::AGENCY]);
