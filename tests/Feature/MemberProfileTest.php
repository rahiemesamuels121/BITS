<?php

use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('members missing contact details are prompted before viewing or submitting programme signup', function (array $missing) {
    $member = User::factory()->for(Role::member())->create($missing);
    $program = Program::factory()->create();
    $this->actingAs($member)->get(route('gpa.account.profile'))->assertOk()->assertSeeText('Complete your profile');

    $this->get(route('gpa.program-registration.create', ['program' => $program->id]))
        ->assertRedirectToRoute('gpa.account.profile')->assertSessionHas('member.profile_program_id', (string) $program->id);
    $this->post(route('gpa.program-registration.store'), ['program_id' => $program->id])->assertRedirectToRoute('gpa.account.profile');
    $this->postJson(route('gpa.program-registration.store'), ['program_id' => $program->id])
        ->assertUnprocessable()->assertJsonValidationErrors(array_keys($missing))->assertJsonPath('profile_url', route('gpa.account.profile'));
    $this->assertDatabaseCount('program_registrations', 0);
})->with([
    'address missing' => [['address' => null]],
    'phone missing' => [['telephone' => null]],
    'both blank' => [['address' => '   ', 'telephone' => '   ']],
]);

test('saving contact details updates only the current member and resumes the selected programme', function () {
    $member = User::factory()->for(Role::member())->create(['address' => null, 'telephone' => null]);
    $other = User::factory()->create();
    $program = Program::factory()->create();
    $this->actingAs($member)->get(route('gpa.program-registration.create', ['program' => $program->id]))->assertRedirectToRoute('gpa.account.profile');

    $this->patch(route('gpa.account.profile.update'), ['address' => '12 Hope Road, Kingston', 'telephone' => '+1 876 555 0100', 'id' => $other->id, 'role_id' => $other->role_id, 'email' => 'forged@example.com'])
        ->assertRedirectToRoute('gpa.program-registration.create', ['program' => $program->id])->assertSessionMissing('member.profile_program_id');

    $this->assertDatabaseHas('users', ['id' => $member->id, 'address' => '12 Hope Road, Kingston', 'telephone' => '+1 876 555 0100', 'email' => $member->email, 'role_id' => $member->role_id]);
    $this->assertDatabaseHas('users', ['id' => $other->id, 'address' => $other->address, 'telephone' => $other->telephone]);
    $this->get(route('gpa.program-registration.create', ['program' => $program->id]))->assertOk();
});

test('profile edits require both contact fields and enforce their length limits', function () {
    $member = User::factory()->for(Role::member())->create(['telephone' => null, 'address' => null]);
    $this->actingAs($member)->patch(route('gpa.account.profile.update'), ['telephone' => ' ', 'address' => ' '])->assertSessionHasErrors(['telephone', 'address']);
    $this->patch(route('gpa.account.profile.update'), ['telephone' => str_repeat('1', 61), 'address' => str_repeat('a', 1001)])->assertSessionHasErrors(['telephone', 'address']);
    $this->assertDatabaseHas('users', ['id' => $member->id, 'telephone' => null, 'address' => null]);
});

test('members can complete their profile without a pending programme and private pages are not cached', function () {
    $member = User::factory()->for(Role::member())->create(['telephone' => null, 'address' => null]);
    $response = $this->actingAs($member)->get(route('gpa.account.profile'))->assertOk()->assertSeeText('Complete your profile');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->patch(route('gpa.account.profile.update'), ['telephone' => '5550100', 'address' => 'Kingston'])->assertRedirectToRoute('gpa.account.profile');
    $this->assertDatabaseHas('users', ['id' => $member->id, 'telephone' => '5550100', 'address' => 'Kingston']);
});

test('guests and nonmembers cannot edit member contact details', function () {
    $this->get(route('gpa.account.profile'))->assertRedirectToRoute('gpa.account.login');
    $this->patchJson(route('gpa.account.profile.update'), [])->assertUnauthorized();
    $user = User::factory()->admin()->create();
    $this->actingAs($user)->get(route('gpa.account.profile'))->assertForbidden();
    $this->patch(route('gpa.account.profile.update'), ['address' => 'Unauthorized', 'telephone' => '5550100'])->assertForbidden();
    $this->assertDatabaseHas('users', ['id' => $user->id, 'address' => $user->address]);
});

test('members can change saved contact details from their profile', function (string $field, string $value) {
    $member = User::factory()->for(Role::member())->create();
    $details = ['telephone' => $member->telephone, 'address' => $member->address];
    $details[$field] = $value;

    $this->actingAs($member)->patch(route('gpa.account.profile.update'), $details)->assertRedirectToRoute('gpa.account.profile');

    $this->assertDatabaseHas('users', ['id' => $member->id] + $details);
    $this->get(route('gpa.account.profile', ['edit' => 1]))->assertOk()
        ->assertSee('name="telephone"', false)->assertSee('name="address"', false)->assertSeeText('Save contact details');
})->with([
    'change phone' => ['telephone', '+1 876 555 0123'],
    'change address' => ['address', '34 Hope Road, Kingston'],
]);

test('saved contact details cannot be cleared', function (string $field) {
    $member = User::factory()->for(Role::member())->create();
    $details = ['telephone' => $member->telephone, 'address' => $member->address];
    $details[$field] = null;

    $this->actingAs($member)->patch(route('gpa.account.profile.update'), $details)->assertSessionHasErrors($field);

    $this->assertDatabaseHas('users', ['id' => $member->id, 'telephone' => $member->telephone, 'address' => $member->address]);
})->with(['telephone', 'address']);

test('members can fill a missing field and later update it', function (string $missingField, string $existingField, string $newValue) {
    $member = User::factory()->for(Role::member())->create([$missingField => null]);
    $this->actingAs($member)->get(route('gpa.account.profile', ['edit' => 1]))->assertOk()
        ->assertSee('name="'.$missingField.'"', false)->assertSee('name="'.$existingField.'"', false);
    $details = [$missingField => $newValue, $existingField => $member->{$existingField}];

    $this->patch(route('gpa.account.profile.update'), $details)->assertRedirectToRoute('gpa.account.profile');

    $this->assertDatabaseHas('users', ['id' => $member->id] + $details);
    $details[$missingField] = 'Another value';
    $this->patch(route('gpa.account.profile.update'), $details)->assertRedirectToRoute('gpa.account.profile');
    $this->assertDatabaseHas('users', ['id' => $member->id] + $details);
})->with([
    'add address' => ['address', 'telephone', '12 Hope Road, Kingston'],
    'add phone' => ['telephone', 'address', '+1 876 555 0100'],
]);

test('contact details display read only until a member chooses edit', function () {
    $member = User::factory()->for(Role::member())->create();

    $this->actingAs($member)->get(route('gpa.account.profile'))->assertOk()
        ->assertSeeText($member->telephone)->assertSeeText($member->address)->assertSeeText('Edit contact details')
        ->assertSee(route('gpa.account.profile', ['edit' => 1]))
        ->assertDontSee('name="telephone"', false)->assertDontSee('name="address"', false);
    $this->get(route('gpa.account.profile', ['edit' => 1]))->assertOk()
        ->assertSee('name="telephone"', false)->assertSee('name="address"', false)->assertSeeText('Cancel');
    $this->patch(route('gpa.account.profile.update'), ['telephone' => '5550100', 'address' => 'Kingston'])->assertRedirectToRoute('gpa.account.profile');
    $this->get(route('gpa.account.profile'))->assertOk()->assertSeeText('5550100')->assertSeeText('Kingston')
        ->assertDontSee('name="telephone"', false);
});

test('invalid edits keep the contact form open with submitted values', function () {
    $member = User::factory()->for(Role::member())->create();

    $this->actingAs($member)->from(route('gpa.account.profile', ['edit' => 1]))
        ->patch(route('gpa.account.profile.update'), ['telephone' => '5550100', 'address' => ''])
        ->assertSessionHasErrors(['address' => 'The address field is required.']);
    $this->get(route('gpa.account.profile', ['edit' => 1]))->assertOk()
        ->assertSee('name="telephone"', false)->assertSee('value="5550100"', false);
    $this->assertDatabaseHas('users', ['id' => $member->id, 'telephone' => $member->telephone, 'address' => $member->address]);
});
