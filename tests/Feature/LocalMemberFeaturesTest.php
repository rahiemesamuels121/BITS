<?php

use App\Models\Article;
use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\MemberContentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('home feeds read published local content and never make an HTTP request', function () {
    $this->travelTo(now()->setDate(2026, 12, 3));
    Article::factory()->create(['title' => 'Local news', 'published_at' => now()->subDay()]);
    Article::factory()->create(['title' => 'Draft news']);
    Article::factory()->create(['title' => 'Future news', 'published_at' => now()->addDay()]);
    Testimonial::factory()->create(['body' => 'Local participant story', 'is_published' => true]);
    Testimonial::factory()->create(['body' => 'Private story']);
    Http::preventStrayRequests();

    $this->get(route('home'))->assertOk()->assertSeeText('Local news')->assertSeeText('Local participant story')
        ->assertDontSeeText('Draft news')->assertDontSeeText('Future news')->assertDontSeeText('Private story');
    Http::assertNothingSent();
});

test('member signup persists a hashed local member account without accepting a privileged role', function () {
    Http::preventStrayRequests();
    $this->seed(RoleSeeder::class);
    Role::member();
    $this->post(route('gpa.account.store'), [
        'roleId' => 1, 'firstname' => 'Jordan', 'lastname' => 'Smith', 'organization' => 'Youth Group',
        'email' => 'JORDAN@example.com', 'password' => 'member-password', 'telephone' => '5550100', 'address' => 'Kingston',
        'id' => 999999, 'role_id' => 2, 'is_active' => false,
    ])->assertRedirectToRoute('login');

    $user = User::where('email', 'jordan@example.com')->sole();
    expect($user->id)->not->toBe(999999);
    expect($user->role->code)->toBe(Role::MEMBER);
    expect($user->account_type)->toBe('organization');
    expect($user->organization)->toBe('Youth Group');
    expect(Hash::check('member-password', $user->password))->toBeTrue();
    expect($user->is_active)->toBeTrue();
    Http::assertNothingSent();
});

test('signup rejects duplicate emails and weak passwords', function () {
    User::factory()->create(['email' => 'existing@example.com']);
    $this->post(route('gpa.account.store'), ['roleId' => 2, 'firstname' => 'Jordan', 'lastname' => 'Smith', 'email' => 'EXISTING@example.com', 'password' => 'short'])
        ->assertSessionHasErrors(['email', 'password']);
    $this->assertDatabaseCount('users', 1);
});

test('programme registration is local idempotent and owned by the signed-in member', function () {
    $role = Role::member();
    $user = User::factory()->for($role)->create();
    $program = Program::factory()->create(['name' => 'Regional Training', 'starts_at' => '2027-02-15']);
    Http::preventStrayRequests();
    $payload = ['program_id' => $program->id, 'FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => $user->email, 'PhoneNumber' => '5550100', 'user_id' => 999, 'ProgramName' => 'Forged programme'];

    $this->actingAs($user)->post(route('gpa.program-registration.store', ['program' => $program->id]), $payload)->assertRedirect();
    $this->post(route('gpa.program-registration.store', ['program' => $program->id]), $payload)->assertRedirect();

    $this->assertDatabaseCount('program_registrations', 1);
    $this->assertDatabaseHas('program_registrations', ['user_id' => $user->id, 'program_id' => $program->id]);
    expect(DB::table('program_registrations')->value('details'))->not->toContain('Jordan');
    Http::assertNothingSent();
});

test('member programmes only show their own registrations in the scheduled sections', function () {
    $this->travelTo(now()->setDate(2026, 12, 3));
    $member = User::factory()->for(Role::member())->create();
    $other = User::factory()->for(Role::member())->create();
    $upcoming = Program::factory()->create(['name' => 'My upcoming training', 'starts_at' => '2027-01-10']);
    $past = Program::factory()->create(['name' => 'My previous training', 'starts_at' => '2026-01-10']);
    $undated = Program::factory()->create(['name' => 'My undated training']);
    ProgramRegistration::factory()->for($member, 'user')->for($upcoming)->create();
    ProgramRegistration::factory()->for($member, 'user')->for($past)->create();
    ProgramRegistration::factory()->for($member, 'user')->for($undated)->create();
    ProgramRegistration::factory()->for($other, 'user')->create();

    $this->actingAs($member)->get(route('gpa.account.programs'))->assertOk()
        ->assertViewHas('programs', fn ($programs) => $programs->pluck('programid')->all() === [$upcoming->id])
        ->assertViewHas('previousPrograms', fn ($programs) => $programs->pluck('programid')->all() === [$past->id])
        ->assertViewHas('undatedPrograms', fn ($programs) => $programs->pluck('programid')->all() === [$undated->id])
        ->assertSeeText('Dates to be confirmed');
});

test('legacy API session values cannot grant access to local private pages', function () {
    $this->withSession(['gpa.account' => ['id' => 42, 'role' => '2', 'name' => 'Forged API identity', 'expires_at' => PHP_INT_MAX], 'gpa.token' => 'old-token'])
        ->get(route('gpa.account.dashboard'))->assertRedirectToRoute('gpa.account.login');
});

test('admins can manage local programmes and publish homepage content', function () {
    $admin = User::factory()->admin()->create();
    $category = DB::table('code_program_type')->insertGetId(['name' => 'Training']);
    $this->actingAs($admin)->post(route('admin.content.store', 'programmes'), ['name' => 'Local training', 'code_program_type_id' => $category, 'starts_at' => '2027-02-01T10:00', 'duration' => 6, 'duration_unit' => 'weeks'])
        ->assertRedirectToRoute('admin.content.index', 'programmes');
    $this->assertDatabaseHas('programs', ['name' => 'Local training']);
    $this->post(route('admin.content.store', 'articles'), ['title' => 'New local announcement', 'short_description' => 'Programme news', 'published_at' => now()->subDay()->format('Y-m-d H:i:s')])->assertRedirect();
    $this->post(route('admin.content.store', 'testimonials'), ['username' => 'Jordan', 'body' => 'A helpful programme.', 'is_published' => true])->assertRedirect();
    $this->get(route('admin.content.index', 'programmes'))->assertOk()->assertSeeText('Local training');
    $program = Program::sole();
    $this->get(route('admin.content.edit', ['type' => 'programmes', 'record' => $program->id]))->assertOk();
    $this->patch(route('admin.content.update', ['type' => 'programmes', 'record' => $program->id]), ['name' => 'Updated training', 'code_program_type_id' => $category, 'starts_at' => '2027-02-01T10:00', 'duration' => 8, 'duration_unit' => 'weeks'])->assertRedirect();
    $this->get(route('home'))->assertOk()->assertSeeText('New local announcement')->assertSeeText('A helpful programme.');
    $article = Article::sole();
    $this->patch(route('admin.content.update', ['type' => 'articles', 'record' => $article->id]), ['title' => $article->title, 'published_at' => null])->assertRedirect();
    $this->get(route('home'))->assertDontSeeText('New local announcement');
});

test('members cannot manage local content and admins cannot publish unsafe links', function () {
    $member = User::factory()->for(Role::member())->create();
    $this->actingAs($member)->get(route('admin.content.index', 'articles'))->assertForbidden();
    $this->post(route('admin.content.store', 'articles'), ['title' => 'Forged'])->assertForbidden();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('admin.content.store', 'articles'), ['title' => 'Unsafe', 'hyperlink' => 'javascript:alert(1)'])->assertSessionHasErrors('hyperlink');
    $this->assertDatabaseCount('articles', 0);
});

test('member content seeding creates categories without fabricating published content', function () {
    $this->seed(MemberContentSeeder::class);
    $this->seed(MemberContentSeeder::class);
    $this->assertDatabaseCount('code_program_type', 2);
    $this->assertDatabaseCount('articles', 0);
    $this->assertDatabaseCount('testimonials', 0);
});

test('login returns members to their requested local programme enrolment', function () {
    $user = User::factory()->for(Role::member())->create(['password' => 'member-password']);
    $program = Program::factory()->create();
    $registration = route('gpa.program-registration.create', ['program' => $program->id]);
    $this->get($registration)->assertRedirectToRoute('gpa.account.login');

    $this->post(route('gpa.account.authenticate'), ['username' => $user->email, 'password' => 'member-password'])->assertRedirect($registration);
});
