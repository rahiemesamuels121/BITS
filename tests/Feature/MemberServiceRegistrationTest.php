<?php

use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function memberServiceDetails(): array
{
    return ['FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => 'jordan@example.com', 'PhoneNumber' => '5550100', 'Organization' => 'Youth Group'];
}

test('the public service catalogue links to member registration', function () {
    $service = Service::factory()->create(['name' => 'Career guidance']);

    $this->get(route('gpa.services'))->assertOk()->assertSeeText('Career guidance')
        ->assertSee(route('gpa.service-registration.create', $service))->assertSeeText('Sign up for this service');
});

test('guests must sign in before registering for a service and return to the chosen service', function () {
    $service = Service::factory()->create();
    $user = User::factory()->for(Role::member())->create(['password' => 'member-password']);
    $destination = route('gpa.service-registration.create', $service);
    $this->get($destination)->assertRedirectToRoute('gpa.account.login');

    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'member-password'])->assertRedirect($destination);
    $this->get($destination)->assertOk()->assertSeeText($service->name)->assertSeeText('Sign up for this service');
});

test('service signup stores encrypted contact details for the authenticated member and route service only', function () {
    $service = Service::factory()->create();
    $other = Service::factory()->create();
    $user = User::factory()->for(Role::member())->create();
    Http::preventStrayRequests();

    $this->actingAs($user)->post(route('gpa.service-registration.store', $service), memberServiceDetails() + ['user_id' => 999, 'service_id' => $other->id])->assertRedirectToRoute('gpa.account.services');

    $registration = ServiceRegistration::sole();
    expect($registration->user_id)->toBe($user->id);
    expect($registration->service_id)->toBe($service->id);
    expect($registration->details['Email'])->toBe('jordan@example.com');
    expect(DB::table('service_registrations')->value('details'))->not->toContain('jordan@example.com');
    expect($registration->toArray())->not->toHaveKey('details');
    Http::assertNothingSent();
});

test('duplicate service registrations are idempotent and show the existing registration', function () {
    $service = Service::factory()->create();
    $user = User::factory()->for(Role::member())->create();
    $this->actingAs($user)->post(route('gpa.service-registration.store', $service), memberServiceDetails())->assertRedirect();

    $this->post(route('gpa.service-registration.store', $service), memberServiceDetails())->assertRedirect();

    $this->assertDatabaseCount('service_registrations', 1);
    $this->get(route('gpa.service-registration.create', $service))->assertOk()->assertSeeText('You’re registered')->assertDontSee('name="Email"', false);
});

test('members see only their own service registrations and contact data', function () {
    $service = Service::factory()->create(['name' => 'Career guidance']);
    $member = User::factory()->for(Role::member())->create();
    $other = User::factory()->for(Role::member())->create();
    $registration = ServiceRegistration::factory()->for($other, 'user')->for($service)->create(['details' => ['Email' => 'private-person@example.com']]);

    $this->actingAs($member)->get(route('gpa.account.services'))->assertOk()
        ->assertViewHas('registrations', fn ($registrations) => $registrations->isEmpty())
        ->assertSeeText('No service registrations yet')->assertDontSeeText('private-person@example.com');
    $this->get(route('gpa.service-registration.create', $service))->assertOk()->assertDontSeeText('You’re registered')->assertDontSeeText('private-person@example.com');
    $this->get(route('gpa.account.services', ['user_id' => $other->id]))->assertViewHas('registrations', fn ($registrations) => $registrations->isEmpty());
});

test('service registration validates required contact details without creating a record', function () {
    $service = Service::factory()->create();
    $member = User::factory()->for(Role::member())->create();

    $this->actingAs($member)->post(route('gpa.service-registration.store', $service), ['Email' => 'invalid'])->assertSessionHasErrors(['FirstName', 'LastName', 'Email', 'PhoneNumber']);

    $this->assertDatabaseCount('service_registrations', 0);
    $this->get('/service-registration/999999')->assertNotFound();
});

test('only members can sign up for services', function (string $roleCode) {
    $service = Service::factory()->create();
    $role = Role::query()->create(['code' => $roleCode, 'name' => ucfirst($roleCode)]);
    $user = User::factory()->for($role)->create();

    $this->actingAs($user)->post(route('gpa.service-registration.store', $service), memberServiceDetails())->assertForbidden();

    $this->assertDatabaseCount('service_registrations', 0);
})->with([Role::AGENCY, Role::STAFF, Role::ADMIN]);

test('guests cannot post service registrations', function () {
    $service = Service::factory()->create();

    $this->postJson(route('gpa.service-registration.store', $service), memberServiceDetails())->assertUnauthorized();

    $this->assertDatabaseCount('service_registrations', 0);
});

test('admin can create services and review programme and service signup records', function () {
    $admin = User::factory()->admin()->create();
    $category = DB::table('code_service_type')->insertGetId(['name' => 'Member support']);
    $this->actingAs($admin)->post(route('admin.content.store', 'services'), ['name' => 'Career guidance', 'description' => 'Plan your next steps.', 'code_service_type_id' => $category])->assertRedirect();
    $service = Service::sole();
    $this->assertDatabaseHas('services', ['name' => 'Career guidance']);
    $registration = ServiceRegistration::factory()->for($service)->create(['details' => memberServiceDetails()]);

    $this->get(route('admin.content.edit', ['type' => 'services', 'record' => $service->id]))->assertOk()->assertSeeText('Member registrations')->assertSeeText('jordan@example.com');
    $this->get(route('admin.content.index', 'services'))->assertOk()->assertSeeText('Career guidance');
    $this->patch(route('admin.content.update', ['type' => 'services', 'record' => $service->id]), ['name' => 'Updated service', 'code_service_type_id' => $category])->assertRedirect();
    $this->assertDatabaseHas('services', ['id' => $service->id, 'name' => 'Updated service']);
    $member = User::factory()->for(Role::member())->create();
    $this->actingAs($member)->get(route('admin.content.edit', ['type' => 'services', 'record' => $service->id]))->assertForbidden();
});
