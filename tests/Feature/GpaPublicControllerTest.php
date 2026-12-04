<?php

use App\Models\Article;
use App\Models\Program;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the homepage renders published local feeds and keeps public destinations reachable', function () {
    Http::preventStrayRequests();
    Article::factory()->create(['title' => 'Youth leadership exchange', 'short_description' => 'Open to Caribbean youth.', 'published_at' => now()->subDay(), 'hyperlink' => 'https://example.com/exchange']);
    Article::factory()->create(['title' => '<script>article</script>', 'published_at' => now()->subDay(), 'hyperlink' => 'javascript:void(0)']);
    Testimonial::factory()->create(['username' => 'Jordan', 'body' => 'The programme helped me prepare.', 'is_published' => true]);

    $this->get(route('home'))->assertOk()->assertSeeText('Youth leadership exchange')->assertSeeText('The programme helped me prepare.')
        ->assertSee('href="https://example.com/exchange"', false)->assertDontSee('href="javascript:', false)
        ->assertSee('<script>article</script>')->assertDontSee('<script>article</script>', false)
        ->assertSee(route('gpa.about'))->assertSee(route('gpa.contact'))->assertSee(route('login'));
    Http::assertNothingSent();
});

test('an empty local news feed leaves testimonials accessible', function () {
    Http::preventStrayRequests();
    Testimonial::factory()->create(['body' => 'It was a valuable experience.', 'is_published' => true]);

    $this->get(route('home'))->assertOk()->assertSeeText('There are no news updates to show right now.')->assertSeeText('It was a valuable experience.');
    Http::assertNothingSent();
});

test('the about and contact routes render the migrated organisation information', function () {
    $this->get(route('gpa.about'))->assertOk()
        ->assertSeeText('Our Mission')
        ->assertSeeText('Our Vision')
        ->assertSeeText('Harry Logan')
        ->assertSee(route('gpa.programs'));

    $this->get(route('gpa.contact'))->assertOk()
        ->assertSeeText('+1 (876) 831-5800')
        ->assertSee('mailto:gpacaricom@gmail.com')
        ->assertSee('mailto:admin@ourgpa.com')
        ->assertSeeText('@gpa_caribbean')
        ->assertSeeText('Send us a message');
});

test('local programme details lead to registration for the selected programme', function () {
    Http::preventStrayRequests();
    $program = Program::factory()->create(['description' => 'Regional leadership training.']);

    $this->get(route('gpa.program', $program))->assertOk()->assertSeeText('Regional leadership training.')
        ->assertSee(route('gpa.program-registration.create', ['program' => $program->id]));
    Http::assertNothingSent();
});

test('programme enrolment stores the selected programme for the authenticated local member', function () {
    $user = User::factory()->for(Role::member())->create();
    $program = Program::factory()->create();
    Http::preventStrayRequests();

    $this->actingAs($user)->post(route('gpa.program-registration.store', ['program' => $program->id]), [
        'FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => 'jordan@example.com', 'PhoneNumber' => '5550100', 'ProgramName' => 'Forged programme',
    ])->assertRedirectToRoute('gpa.program-registration.create', ['program' => $program->id]);

    $this->assertDatabaseHas('program_registrations', ['user_id' => $user->id, 'program_id' => $program->id]);
    Http::assertNothingSent();
});

test('guests can see every local program without calling the external program feed', function () {
    Http::preventStrayRequests();
    $categoryId = DB::table('code_program_type')->insertGetId(['name' => 'Education & leadership']);
    DB::table('code_program_type')->insert(['name' => 'Empty category']);
    DB::table('programs')->insert([
        ['name' => 'Youth Leadership', 'description' => 'Develop practical leadership skills.', 'code_program_type_id' => $categoryId],
        ['name' => 'Education Exchange', 'description' => null, 'code_program_type_id' => $categoryId],
        ['name' => '<script>unsafeProgram()</script>', 'description' => '<script>unsafeDescription()</script>', 'code_program_type_id' => $categoryId],
    ]);

    $response = $this->get(route('gpa.programs'));

    $response->assertOk()
        ->assertViewIs('gpa.programs')
        ->assertSeeText('Youth Leadership')
        ->assertSeeText('Education Exchange')
        ->assertSeeText('3 programmes available')
        ->assertSeeText('Education & leadership')
        ->assertSeeText('Develop practical leadership skills.')
        ->assertSee('<script>unsafeDescription()</script>')
        ->assertDontSee('<script>unsafeDescription()</script>', false)
        ->assertSee('<script>unsafeProgram()</script>')
        ->assertDontSee('<script>unsafeProgram()</script>', false);
    $this->assertGuest();
    Http::assertNothingSent();
});

test('the public programs page shows an empty state when categories have no programs', function () {
    Http::preventStrayRequests();
    DB::table('code_program_type')->insert(['name' => 'Education']);

    $response = $this->get(route('gpa.programs'));

    $response->assertOk()
        ->assertSeeText('Programmes coming soon')
        ->assertSeeText('There are no programmes to show right now.')
        ->assertSee(route('gpa.contact'));
    Http::assertNothingSent();
});

test('the navigation links directly to programs without a dropdown', function () {
    $response = $this->get(route('gpa.contact'));

    $response->assertOk()
        ->assertSee('href="'.route('gpa.programs').'"', false)
        ->assertSeeText('Programmes')
        ->assertDontSee('class="gpa-program-menu"', false);
});

test('selecting a program type shows only programs in that category', function () {
    Http::preventStrayRequests();
    $educationId = DB::table('code_program_type')->insertGetId(['name' => 'Education']);
    $travelId = DB::table('code_program_type')->insertGetId(['name' => 'Travel']);
    DB::table('programs')->insert([
        ['name' => 'Academic Exchange', 'code_program_type_id' => $educationId],
        ['name' => 'Summer Work', 'code_program_type_id' => $travelId],
    ]);

    $response = $this->get(route('gpa.programs', ['type' => $educationId]));

    $response->assertOk()
        ->assertSeeText('Academic Exchange')
        ->assertDontSeeText('Summer Work')
        ->assertSeeText('1 program available');
    Http::assertNothingSent();
});

test('the programs page rejects an invalid category filter', function (string $type) {
    $this->get(route('gpa.programs', ['type' => $type]))->assertSessionHasErrors('type');
})->with(['missing category' => '999999', 'malformed category' => 'not-a-number']);

test('program search matches names and descriptions', function (string $search, string $expected, string $excluded) {
    Http::preventStrayRequests();
    $categoryId = DB::table('code_program_type')->insertGetId(['name' => 'Education']);
    DB::table('programs')->insert([
        ['name' => 'Academic Exchange', 'description' => 'International study opportunities.', 'code_program_type_id' => $categoryId],
        ['name' => 'Leadership Training', 'description' => 'Hands-on mentorship.', 'code_program_type_id' => $categoryId],
    ]);

    $response = $this->get(route('gpa.programs', ['q' => $search]));

    $response->assertOk()
        ->assertSeeText($expected)
        ->assertDontSeeText($excluded)
        ->assertSeeText('1 program available');
    Http::assertNothingSent();
})->with([
    'name' => ['Exchange', 'Academic Exchange', 'Leadership Training'],
    'description' => ['mentorship', 'Leadership Training', 'Academic Exchange'],
]);

test('program search and type filters work together and retain the selected values', function () {
    Http::preventStrayRequests();
    $educationId = DB::table('code_program_type')->insertGetId(['name' => 'Education']);
    $travelId = DB::table('code_program_type')->insertGetId(['name' => 'Travel']);
    DB::table('programs')->insert([
        ['name' => 'Leadership Training', 'description' => 'Hands-on mentorship.', 'code_program_type_id' => $educationId],
        ['name' => 'Academic Exchange', 'description' => 'International study.', 'code_program_type_id' => $educationId],
        ['name' => 'Summer Work', 'description' => 'Overseas mentorship.', 'code_program_type_id' => $travelId],
    ]);

    $response = $this->get(route('gpa.programs', ['type' => $educationId, 'q' => '  mentorship  ']));

    $response->assertOk()
        ->assertSeeText('Leadership Training')
        ->assertDontSeeText('Academic Exchange')
        ->assertDontSeeText('Summer Work')
        ->assertSeeText('1 program available')
        ->assertSee('value="mentorship"', false)
        ->assertSee('value="'.$educationId.'" selected', false)
        ->assertSeeText('Clear filters');
    Http::assertNothingSent();
});

test('a program search with no results offers a clear filter action and escapes its query', function () {
    $search = '<script>search()</script>';

    $response = $this->get(route('gpa.programs', ['q' => $search]));

    $response->assertOk()
        ->assertSeeText('No matching programmes')
        ->assertDontSeeText('Programmes coming soon')
        ->assertSee($search)
        ->assertDontSee($search, false)
        ->assertSeeText('Clear filters');
});

test('program search rejects invalid input', function (mixed $search) {
    $this->get(route('gpa.programs', ['q' => $search]))->assertSessionHasErrors('q');
})->with([
    'too long' => str_repeat('x', 201),
    'array' => [['unexpected']],
]);
