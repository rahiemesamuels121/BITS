<?php

use App\Services\Auth\GpaSession;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

function gpaWorkAndTravelApplication(): array
{
    return [
        'FirstName' => 'Jordan',
        'LastName' => 'Smith',
        'PassportNumber' => '001A',
        'DepartureDate' => '2027-05-25',
        'ReturnDate' => '2027-09-09',
        'PreviousJ1' => '0',
        'AcademicYear' => '3',
        'initials' => array_fill(0, 7, 'JS'),
        'applicant_signature' => 'Jordan Smith',
        'signature_date' => '2026-12-01',
        'AmountPaid' => '150.25',
        'CurrencyCode' => 'USD',
        'PaymentReference' => 'PAY-001',
        'SubmittedAt' => '2026-12-01',
        'receipt' => UploadedFile::fake()->image('receipt.png'),
    ];
}

test('the Work and Travel wizard keeps its stages and requires a GPA session to accept submissions', function () {
    $this->get(route('gpa.travel.create'))->assertOk()
        ->assertSeeText('Summer Work and Travel Registration 2027')
        ->assertSeeText('Programme acknowledgements')
        ->assertSeeText('Photograph of payment receipt');

    $this->post(route('gpa.travel.store'), [], ['Accept' => 'application/json'])->assertUnauthorized();
});

test('the application and receipt reach the GPA API in its existing multipart format', function () {
    app(GpaSession::class)->start(42, 'Jordan Smith', '2', 'gpa-member-token');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/WorkAndTravel/applications/hasExistingApplication?year=2026' => Http::response(['success' => true, 'data' => false]),
        'https://api.ourgpa.com/WorkAndTravel/applications/postApplication' => Http::response(['success' => true, 'message' => 'Application accepted.']),
    ]);

    $this->post(route('gpa.travel.store'), gpaWorkAndTravelApplication(), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('message', 'Application accepted.');

    Http::assertSent(function (Request $request): bool {
        if (! $request->hasFile('PaymentProof', filename: 'receipt.png')) {
            return false;
        }

        $parts = array_column($request->data(), 'contents', 'name');
        $application = json_decode($parts['ApplicationJson'], true);
        $payment = json_decode($parts['PaymentRequest'], true);

        return $request->hasHeader('Authorization', 'Bearer gpa-member-token')
            && $application['PassportNumber'] === '001A'
            && $application['PreviousJ1'] === false
            && $application['AcademicYear'] === 3
            && $application['AllAcknowledgementsApproved'] === true
            && $payment['AmountPaid'] === 150.25
            && $payment['SubmittedAt'] === '2026-12-01T00:00:00';
    });
});

test('incomplete acknowledgement and an invalid date cannot submit an application', function () {
    app(GpaSession::class)->start(42, 'Jordan Smith', '2', 'gpa-member-token');
    Http::preventStrayRequests();
    $application = gpaWorkAndTravelApplication();
    $application['ReturnDate'] = '2027-05-01';
    $application['initials'][0] = '';
    $file = tmpfile();
    fwrite($file, 'not an image');
    $application['receipt'] = new UploadedFile(stream_get_meta_data($file)['uri'], 'receipt.png', 'image/png', UPLOAD_ERR_OK, true);

    $this->post(route('gpa.travel.store'), $application, ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['ReturnDate', 'initials.0', 'receipt']);

    Http::assertNothingSent();
});

test('a second application does not send another payment receipt', function () {
    app(GpaSession::class)->start(42, 'Jordan Smith', '2', 'gpa-member-token');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/WorkAndTravel/applications/hasExistingApplication?year=2026' => Http::response(['success' => true, 'data' => true]),
    ]);

    $this->post(route('gpa.travel.store'), gpaWorkAndTravelApplication(), ['Accept' => 'application/json'])
        ->assertConflict()
        ->assertJsonPath('message', 'You already have an application for this season.');

    Http::assertSentCount(1);
});

test('application progress shows stages in order and the profile can download its record', function () {
    app(GpaSession::class)->start(42, 'Jordan Smith', '2', 'gpa-member-token');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.ourgpa.com/WorkAndTravel/applications/17/progress' => Http::response(['success' => true, 'data' => [
            'Success' => true,
            'Data' => [
                ['StageCode' => 'DOCUMENTS_DEPOSIT', 'StageName' => 'Documents and deposit', 'DisplayOrder' => 2, 'StatusCode' => 'in_progress', 'StatusName' => 'In Progress'],
                ['StageCode' => 'REGISTRATION', 'StageName' => 'Registration complete', 'DisplayOrder' => 1, 'StatusCode' => 'completed', 'StatusName' => 'Completed'],
            ],
        ]]),
        'https://api.ourgpa.com/WorkAndTravel/applications/getExistingApplication?year=2026' => Http::response(['success' => true, 'data' => [
            'Id' => 17,
            'FirstName' => 'Jordan',
            'LastName' => 'Smith',
            'DateOfBirth' => '2000-12-02',
            'AllAcknowledgementsApproved' => true,
        ]]),
    ]);

    $this->get(route('gpa.travel.progress'))->assertOk()
        ->assertSeeText('1 of 2 Complete')
        ->assertSeeTextInOrder(['Your Work & Travel Journey', 'Registration complete', 'Documents and deposit']);
    $this->get(route('gpa.travel.review'))->assertOk()
        ->assertSeeText('02 Dec 2000')
        ->assertSeeText('Acknowledgements Approved');

    $pdf = $this->get(route('gpa.travel.download'));
    $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($pdf->headers->get('Cache-Control'))->toContain('no-store');
    expect($pdf->getContent())->toStartWith('%PDF-1.4')->toContain('Jordan Smith');
});

test('an organisation account cannot fetch a private application PDF', function () {
    app(GpaSession::class)->start(42, 'Caribbean Youth Group', '1', 'gpa-member-token');
    Http::preventStrayRequests();

    $this->get(route('gpa.travel.download'))->assertForbidden();

    Http::assertNothingSent();
});
