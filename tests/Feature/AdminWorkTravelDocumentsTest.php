<?php

use App\Models\PaymentDocument;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admins can review uploaded PDF and image documents with private inline responses', function (string $type, string $mime) {
    Storage::fake('local');
    $file = $type === 'pdf'
        ? UploadedFile::fake()->createWithContent('receipt.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF")
        : UploadedFile::fake()->image('receipt.png');
    $path = $file->store('work-travel/documents', 'local');
    $document = PaymentDocument::factory()->create(['file_path' => $path, 'original_name' => 'Receipt <script>alert(1)</script>.'.$type]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.travel.show', $document->application))
        ->assertOk()->assertSee('Documents')->assertSee('Review document')
        ->assertSee('Receipt <script>alert(1)</script>.'.$type)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee(route('admin.travel.receipt.preview', $document->application), false)
        ->assertDontSee($path);
    $response = $this->get(route('admin.travel.receipt.preview', $document->application));

    $response->assertOk()->assertHeader('Content-Type', $mime)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Disposition', 'inline; filename=payment-receipt.'.$type)
        ->assertStreamedContent($file->getContent());
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    Storage::disk('local')->assertExists($path);
})->with([['pdf', 'application/pdf'], ['png', 'image/png']]);

test('document preview requires an administrator sign in', function () {
    $application = WorkTravelApplication::factory()->draft()->create();

    $this->get(route('admin.travel.receipt.preview', $application))->assertRedirect(route('admin.login'));
});

test('non administrators cannot review application documents', function (string $role) {
    $application = WorkTravelApplication::factory()->draft()->create();
    $user = User::factory()->for(Role::firstOrCreate(['code' => $role], ['name' => ucfirst($role)]))->create();

    $this->actingAs($user)->get(route('admin.travel.receipt.preview', $application))->assertForbidden();
})->with([Role::MEMBER, Role::AGENCY, Role::STAFF, Role::APPLICANT]);

test('the documents section has an empty state before any upload', function () {
    $application = WorkTravelApplication::factory()->draft()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.travel.show', $application))
        ->assertOk()->assertSee('No documents uploaded yet')->assertDontSee('Review document');
    $this->get(route('admin.travel.receipt.preview', $application))->assertNotFound();
});

test('missing files are shown as unavailable and cannot be previewed', function () {
    Storage::fake('local');
    $document = PaymentDocument::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.travel.show', $document->application))
        ->assertOk()->assertSee('File unavailable')->assertDontSee('Review document');
    $this->get(route('admin.travel.receipt.preview', $document->application))->assertNotFound();

    Storage::disk('local')->assertMissing($document->file_path);
});

test('legacy application receipts remain available for admin review', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->image('legacy.png')->store('work-travel/legacy', 'local');
    $application = WorkTravelApplication::factory()->draft()->create(['receipt_path' => $path]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.travel.show', $application))
        ->assertOk()->assertSee('Payment receipt')->assertSee('Review document');
    $this->get(route('admin.travel.receipt.preview', $application))->assertOk()->assertHeader('Content-Type', 'image/png');

    Storage::disk('local')->assertExists($path);
});

test('unsafe file contents cannot be served inline even when stored as a PDF', function () {
    Storage::fake('local');
    Storage::disk('local')->put('work-travel/disguised.pdf', '<html><script>alert(1)</script></html>');
    $document = PaymentDocument::factory()->create(['file_path' => 'work-travel/disguised.pdf', 'mime_type' => 'application/pdf']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.travel.receipt.preview', $document->application))->assertStatus(415);

    Storage::disk('local')->assertExists('work-travel/disguised.pdf');
});
