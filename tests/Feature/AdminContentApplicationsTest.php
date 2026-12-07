<?php

use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('content lists link to a separate add form and application overview', function (string $type, string $model, string $registrationModel) {
    $admin = User::factory()->admin()->create();
    $record = $model::factory()->create(['name' => 'Available opportunity']);
    $registrationModel::factory()->create([$type === 'programmes' ? 'program_id' : 'service_id' => $record->id]);

    $this->actingAs($admin)->get(route('admin.content.index', $type))->assertOk()
        ->assertSeeText('Available opportunity')->assertSeeText('View applications')
        ->assertSee(route('admin.content.show', ['type' => $type, 'record' => $record->id]))
        ->assertSee(route('admin.content.create', $type))->assertDontSee('name="name"', false)
        ->assertViewHas('records', fn ($records) => $records->sole()->registrations_count === 1);
    $this->get(route('admin.content.create', $type))->assertOk()->assertSee('name="name"', false)
        ->assertSee(route('admin.content.store', $type));
})->with([
    'programmes' => ['programmes', Program::class, ProgramRegistration::class],
    'services' => ['services', Service::class, ServiceRegistration::class],
]);

test('selected opportunities show only their applicants with submitted and member details', function (string $type, string $model, string $registrationModel) {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->for(Role::member())->create(['name' => 'Account holder']);
    $member->forceFill(['address' => 'Kingston profile address', 'telephone' => '5550199'])->save();
    $record = $model::factory()->create();
    $foreignKey = $type === 'programmes' ? 'program_id' : 'service_id';
    $registration = $registrationModel::factory()->for($member, 'user')->create([$foreignKey => $record->id, 'details' => ['FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => 'submitted@example.org', 'PhoneNumber' => '5550100', 'Organization' => '<script>alert(1)</script>']]);
    $registrationModel::factory()->create(['details' => ['Email' => 'different-opportunity@example.org']]);

    $response = $this->actingAs($admin)->get(route('admin.content.show', ['type' => $type, 'record' => $record->id]));

    $applicationUrl = route('admin.content.application', ['type' => $type, 'record' => $record->id, 'application' => $registration->id]);
    $response->assertOk()->assertSeeText('Jordan Smith')->assertSeeText('submitted@example.org')
        ->assertSeeText('5550100')->assertSee('<table', false)->assertSee($applicationUrl)
        ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSeeText('different-opportunity@example.org')->assertDontSee($member->password, false)
        ->assertViewHas('registrations', fn ($registrations) => $registrations->total() === 1);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->get($applicationUrl)->assertOk()->assertSeeText('Jordan Smith')->assertSeeText('Account holder')
        ->assertSeeText('Kingston profile address')->assertSee('<script>alert(1)</script>')
        ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee($member->password, false);
    $otherRecord = $model::factory()->create();
    $this->get(route('admin.content.application', ['type' => $type, 'record' => $otherRecord->id, 'application' => $registration->id]))->assertNotFound();
    $this->get(route('admin.content.show', ['type' => $type, 'record' => 999999]))->assertNotFound();
})->with([
    'programmes' => ['programmes', Program::class, ProgramRegistration::class],
    'services' => ['services', Service::class, ServiceRegistration::class],
]);

test('opportunity overviews show an empty state and paginate all applications', function (string $type, string $model, string $registrationModel) {
    $admin = User::factory()->admin()->create();
    $record = $model::factory()->create();
    $url = route('admin.content.show', ['type' => $type, 'record' => $record->id]);
    $this->actingAs($admin)->get($url)->assertOk()->assertSeeText('No applications yet.');
    $registrationModel::factory()->count(21)->create([$type === 'programmes' ? 'program_id' : 'service_id' => $record->id]);

    $this->get($url)->assertOk()->assertViewHas('registrations', fn ($registrations) => $registrations->total() === 21 && $registrations->count() === 20);
    $this->get($url.'?page=2')->assertOk()->assertSeeText('Showing')->assertSeeText('21–21')->assertViewHas('registrations', fn ($registrations) => $registrations->count() === 1);
})->with([
    'programmes' => ['programmes', Program::class, ProgramRegistration::class],
    'services' => ['services', Service::class, ServiceRegistration::class],
]);

test('guests and nonadmins cannot access add forms or applicant information', function (string $type, string $model) {
    $record = $model::factory()->create();
    $registrationModel = $type === 'programmes' ? ProgramRegistration::class : ServiceRegistration::class;
    $registration = $registrationModel::factory()->create([$type === 'programmes' ? 'program_id' : 'service_id' => $record->id]);
    $urls = [route('admin.content.create', $type), route('admin.content.show', ['type' => $type, 'record' => $record->id]), route('admin.content.application', ['type' => $type, 'record' => $record->id, 'application' => $registration->id])];
    foreach ($urls as $url) {
        $this->get($url)->assertRedirectToRoute('admin.login');
    }
    foreach ([Role::MEMBER, Role::STAFF, Role::AGENCY] as $code) {
        $role = Role::query()->create(['code' => $code, 'name' => ucfirst($code)]);
        $user = User::factory()->for($role)->create();
        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }
})->with([
    'programmes' => ['programmes', Program::class],
    'services' => ['services', Service::class],
]);
