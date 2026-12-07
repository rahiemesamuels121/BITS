<?php

use App\Models\PaymentDocument;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function paymentDocumentSubmission(UploadedFile $receipt): array
{
    return ['FirstName' => 'Jordan', 'LastName' => 'Smith', 'Email' => 'jordan@example.com',
        'initials' => array_fill(0, 7, 'JS'), 'applicant_signature' => 'Jordan Smith', 'signature_date' => '2026-12-04',
        'AmountPaid' => '125.50', 'CurrencyCode' => 'USD', 'PaymentReference' => 'REF-DOCUMENT', 'receipt' => $receipt];
}

test('an image or PDF payment document and amount are saved against the members application number', function (string $type) {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $other = WorkTravelApplication::factory()->draft()->create();
    $receipt = $type === 'pdf' ? UploadedFile::fake()->createWithContent('receipt.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF") : UploadedFile::fake()->image('receipt.png');

    $this->actingAs($member)->postJson(route('gpa.travel.store'), paymentDocumentSubmission($receipt) + ['application_id' => $other->id])->assertOk();

    $document = PaymentDocument::sole();
    expect($document->application_id)->toBe($application->id);
    expect($document->amount_paid)->toBe(125.5);
    expect($document->currency_code)->toBe('USD');
    expect($document->original_name)->toBe($receipt->getClientOriginalName());
    expect($document->mime_type)->toBe($type === 'pdf' ? 'application/pdf' : 'image/png');
    expect($document->file_size)->toBeGreaterThan(0);
    expect($document->application->id)->toBe($application->id);
    expect($application->fresh()->paymentData()['AmountPaid'])->toBe(125.5);
    expect($application->fresh()->receiptPath())->toBe($document->file_path);
    Storage::disk('local')->assertExists($document->file_path);
    expect(DB::table('payment_documents')->value('payment_reference'))->not->toContain('REF-DOCUMENT');
    expect($document->toArray())->not->toHaveKeys(['amount_paid', 'file_path', 'original_name']);
    $this->assertDatabaseHas('work_travel_payments', ['application_id' => $application->id, 'amount_paid' => null, 'receipt_path' => null]);
    $this->get(route('admin.travel.receipt', $application))->assertForbidden();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('admin.travel.receipt', $application))->assertOk()->assertDownload('payment-receipt.'.$type);
})->with(['pdf', 'png']);

test('invalid payment amounts do not create documents or leave uploaded files', function (mixed $amount) {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $payload = paymentDocumentSubmission(UploadedFile::fake()->image('receipt.png'));
    $payload['AmountPaid'] = $amount;

    $this->actingAs($member)->postJson(route('gpa.travel.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('AmountPaid');

    $this->assertDatabaseCount('payment_documents', 0);
    expect(WorkTravelApplication::sole()->status->code)->toBe('registered');
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['missing' => null, 'zero' => 0, 'negative' => -1, 'too many decimals' => '12.345']);

test('unsupported disguised and oversized documents are rejected without saving payment records', function (string $type) {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    WorkTravelApplication::factory()->draft()->for($member, 'user')->create();
    $receipt = match ($type) {
        'disguised' => UploadedFile::fake()->createWithContent('receipt.pdf', '<html>This is not a PDF.</html>')->mimeType('text/html'),
        'oversized' => UploadedFile::fake()->create('receipt.pdf', 5121, 'application/pdf'),
        default => UploadedFile::fake()->create('receipt.exe', 1, 'application/octet-stream'),
    };

    $this->actingAs($member)->postJson(route('gpa.travel.store'), paymentDocumentSubmission($receipt))->assertUnprocessable()->assertJsonValidationErrors('receipt');

    $this->assertDatabaseCount('payment_documents', 0);
    expect(WorkTravelApplication::sole()->status->code)->toBe('registered');
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['disguised', 'oversized', 'executable']);

test('existing encrypted payment amounts and receipt paths migrate into payment documents', function () {
    $application = WorkTravelApplication::factory()->draft()->create();
    $application->paymentDetails()->create(['amount_paid' => 99.5, 'currency_code' => 'JMD', 'payment_reference' => 'OLD-REF', 'receipt_path' => 'private/old-receipt.pdf']);
    $migration = require database_path('migrations/2026_12_04_143225_create_payment_documents_table.php');
    $migration->down();

    $migration->up();

    $document = PaymentDocument::sole();
    expect($document->application_id)->toBe($application->id);
    expect($document->amount_paid)->toBe(99.5);
    expect($document->file_path)->toBe('private/old-receipt.pdf');
    expect($application->fresh()->paymentData()['PaymentReference'])->toBe('OLD-REF');
    expect($application->fresh()->receiptPath())->toBe('private/old-receipt.pdf');
    $this->assertDatabaseHas('work_travel_payments', ['application_id' => $application->id, 'amount_paid' => null, 'receipt_path' => null]);
});

test('payment documents cannot reference a nonexistent application', function () {
    $this->expectException(QueryException::class);
    DB::table('payment_documents')->insert(['application_id' => 999999, 'file_path' => 'private/receipt.pdf']);
});
