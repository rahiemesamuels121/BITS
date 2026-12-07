<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('applying prompts guests to log in and email signup takes them to the five steps', function () {
    $this->get('/')->assertOk()->assertDontSeeText('Apply for a loan');
    $this->get('/forms/public/loan-application')->assertRedirect('/loan-application');
    $this->get(route('loans.apply'))->assertRedirect(route('login', ['from' => 'loan']));
    $this->get(route('login', ['from' => 'loan']))->assertOk()->assertViewIs('auth.login')->assertSee(route('login.store'))->assertSee(route('loans.signup'));
    $this->postJson(route('loans.store'))->assertUnauthorized();
    $this->get(route('loans.signup'))->assertOk()->assertSeeText('Sign up with Google')->assertSeeText('Sign up with email')->assertSee(route('login', ['from' => 'loan']));
    $this->seed(RoleSeeder::class);
    Role::member();
    $this->post(route('loans.register'), [
        'name' => 'Alex Example', 'email' => 'Alex@example.org',
        'password' => 'an-example-password', 'password_confirmation' => 'an-example-password',
    ])->assertRedirect(route('loans.apply'));
    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('alex@example.org');
    expect($user->role_id)->toBe(4);
    $this->get(route('forms.create'))->assertForbidden();
    $this->get(route('loans.signup'))->assertRedirect(route('loans.apply'));
    $this->get(route('loans.apply'))->assertOk()->assertSeeTextInOrder(['General information', 'School information', 'Two references', 'Guarantor', 'Loan type']);
});

test('an existing applicant can sign in from signup and return to their application', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create(['password' => 'an-example-password']);
    $this->get(route('loans.signup'));
    $this->from(route('loans.signup'))->post(route('loans.register'), [
        'email' => $user->email, 'name' => 'Another person', 'password' => 'another-password', 'password_confirmation' => 'another-password',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'an-example-password'])->assertRedirect(route('loans.apply'));
    $this->assertAuthenticatedAs($user);
});

test('an applicant receives a reference and administrators can review the completed application', function () {
    Storage::fake('local');
    $applicant = User::factory()->create();
    $this->actingAs($applicant);
    $answers = [
        'first_name' => 'Alex', 'last_name' => 'Example', 'email' => 'alex@example.org', 'phone' => '55501001',
        'school_name' => 'Example College', 'programme' => 'Accounting', 'year_of_study' => 'Second year',
        'reference_1_name' => 'Sam Example', 'reference_1_phone' => '55501002', 'reference_1_relationship' => 'Mentor',
        'reference_2_name' => 'Jo Example', 'reference_2_relationship' => 'Lecturer',
        'guarantor_name' => 'Lee Example', 'guarantor_phone' => '55501004', 'guarantor_relationship' => 'Parent',
        'loan_type' => 'Tuition',
    ];
    $this->postJson(route('loans.store'), ['answers' => $answers])->assertUnprocessable()->assertJsonValidationErrors('answers.reference_2_phone');
    $answers['reference_2_phone'] = '55501003';
    $this->post(route('loans.store'), ['answers' => $answers])->assertRedirect(route('loans.apply'))->assertSessionHas('loan_receipt');
    $id = session('loan_receipt');
    expect(Storage::disk('local')->json("loan-applications/$id.json")['applicant_id'])->toBe($applicant->id);
    $this->get(route('loans.apply'))->assertSeeText($id);
    $this->post(route('logout'));
    $this->get(route('loans.show', $id))->assertRedirect(route('admin.login'));
    $this->actingAs(User::factory()->create())->get(route('loans.show', $id))->assertForbidden();
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->for(Role::where('code', Role::ADMIN)->sole())->create();
    $this->actingAs($admin)->get('/dashboard/loan-applications')->assertNotFound();
    $this->get('/dashboard/loan-applications/'.$id)->assertNotFound();
    $this->get(route('loans.index'))->assertOk()->assertSeeText($id)->assertSee('data-private-page')->assertDontSee('admin-sidebar');
    $this->get(route('loans.show', $id))->assertOk()->assertSeeText('Alex')->assertSeeText('Tuition');
});

test('signing in through the shared loan login returns the applicant to their application', function () {
    $user = User::factory()->create(['password' => 'an-example-password']);

    $this->get(route('login', ['from' => 'loan']))->assertOk();
    $this->from(route('login', ['from' => 'loan']))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'an-example-password',
    ])->assertRedirect(route('loans.apply'));
    $this->assertAuthenticatedAs($user);
});
