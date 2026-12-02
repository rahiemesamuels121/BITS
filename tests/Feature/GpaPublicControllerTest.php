<?php

use App\Services\Auth\GpaSession;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('the homepage renders the GPA feeds and keeps the public and BITS destinations reachable', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/Article/getAllArticles' => Http::response(['success' => true, 'data' => [
            ['title' => 'Youth leadership exchange', 'shortDescription' => 'Open to Caribbean youth.', 'createdDate' => '2026-11-30', 'hyperlink' => 'https://example.com/exchange'],
            ['title' => '<script>article</script>', 'hyperlink' => 'javascript:void(0)'],
        ]]),
        'https://api.ourgpa.com/Testimonial/getAllTestimonials' => Http::response(['success' => false, 'data' => [
            ['username' => 'Jordan', 'testimonialTitle' => 'Program participant', 'testimonialBody' => 'The program helped me prepare.'],
        ]]),
    ]);

    $this->get(route('home'))->assertOk()
        ->assertSeeText('Caribbean talent.')
        ->assertSeeText('Youth leadership exchange')
        ->assertSeeText('The program helped me prepare.')
        ->assertSee('href="https://example.com/exchange"', false)
        ->assertDontSee('href="javascript:', false)
        ->assertSee('<script>article</script>')
        ->assertDontSee('<script>article</script>', false)
        ->assertSee(route('gpa.about'))
        ->assertSee(route('gpa.contact'))
        ->assertSee(route('gpa.travel.information'))
        ->assertSee(route('what-we-do'))
        ->assertSee(route('login'))
        ->assertSee(route('loans.apply'));
});

test('an unavailable news feed leaves the homepage and testimonials accessible', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/Article/getAllArticles' => Http::failedConnection(),
        'https://api.ourgpa.com/Testimonial/getAllTestimonials' => Http::response(['data' => [
            ['username' => 'Jordan', 'testimonialBody' => 'It was a valuable experience.'],
        ]]),
    ]);

    $this->get(route('home'))->assertOk()
        ->assertSeeText('There are no news updates to show right now.')
        ->assertSeeText('It was a valuable experience.');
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
        ->assertSee('mailto:gpacaribbean@gmail.com')
        ->assertSeeText('@gpa_caribbean')
        ->assertSeeText('Send us a message');
});

test('program details lead to registration for the selected program', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/Program/getAllPrograms' => Http::response(['data' => [
            ['programid' => 8, 'programName' => 'Caribbean Leadership'],
        ]]),
        'https://api.ourgpa.com/Program/getProgram/8' => Http::response(['success' => true, 'data' => [
            'programid' => 8, 'programName' => 'Caribbean Leadership', 'programDescription' => 'Regional leadership training.', 'programDate' => '2027-02-16',
        ]]),
    ]);

    $this->get(route('gpa.programs'))->assertOk()
        ->assertSee(route('gpa.program', 8));
    $this->get(route('gpa.program', 8))->assertOk()
        ->assertSeeText('Regional leadership training.')
        ->assertSee(route('gpa.program-registration.create', ['program' => 8]));
});

test('program enrollment sends the selected program using the authenticated GPA session', function () {
    config(['gpa.program_registration_endpoint' => 'Program/enroll']);
    app(GpaSession::class)->start(42, 'Jordan Smith', '2', 'gpa-member-token');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/Program/getProgram/8' => Http::response(['data' => ['programName' => 'Caribbean Leadership']]),
        'https://api.ourgpa.com/Program/enroll' => Http::response(['success' => true, 'message' => 'Registration received.']),
    ]);

    $this->post(route('gpa.program-registration.store', ['program' => 8]), [
        'FirstName' => 'Jordan',
        'LastName' => 'Smith',
        'Email' => 'jordan@example.com',
        'PhoneNumber' => '555-0100',
        'ProgramName' => 'An unverified program',
    ])->assertRedirectToRoute('gpa.program-registration.create', ['program' => 8])
        ->assertSessionHas('gpa.status', 'Registration received.');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.ourgpa.com/Program/enroll'
        && $request->hasHeader('Authorization', 'Bearer gpa-member-token')
        && $request['ProgramName'] === 'Caribbean Leadership');
});
