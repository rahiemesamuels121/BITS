<?php

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkTravelApplication;
use App\Models\WorkTravelDocument;
use App\Models\WorkTravelDocumentType;
use Database\Seeders\WorkTravelDocumentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function stageDocumentApplication(User $member, string $status = 'awaiting_registration_document'): WorkTravelApplication
{
    $application = WorkTravelApplication::factory()->for($member, 'user')->create();
    $application->status()->associate(CodeWorkAndTravelApplicationStatus::where('code', $status)->sole());
    $application->forceFill(['confirmed_at' => now()])->save();

    return $application;
}

test('the thirteen legacy document types retain their codes flags and mapped stages without duplicate seed rows', function () {
    $this->seed(WorkTravelDocumentTypeSeeder::class);
    $this->seed(WorkTravelDocumentTypeSeeder::class);

    $this->assertDatabaseCount('work_travel_document_types', 13);
    $this->assertDatabaseHas('work_travel_document_types', ['document_code' => 'PREVIOUS_US_VISA', 'legacy_document_type_id' => 10, 'is_required' => false, 'is_active' => true, 'legacy_required_stage_id' => 2]);
    expect(WorkTravelDocumentType::where('document_code', 'REGISTRATION_FORM')->sole()->requiredStatus->code)->toBe('awaiting_registration_document');
    expect(WorkTravelDocumentType::where('document_code', 'PASSPORT')->sole()->requiredStatus->code)->toBe('awaiting_program_fee_payment');
    expect(WorkTravelDocumentType::where('document_code', 'JOB_OFFER')->sole()->requiredStatus->code)->toBe('interview_placement');
    expect(WorkTravelDocumentType::where('document_code', 'FLIGHT_DETAILS')->sole()->requiredStatus->code)->toBe('pre_departure');
    expect(CodeWorkAndTravelApplicationStatus::workflow()->pluck('code')->all())->toBe([
        'pending_review', 'registered', 'awaiting_registration_document', 'awaiting_program_fee_payment', 'interview_placement', 'visa_processing', 'pre_departure', 'ready_to_travel',
    ]);
});

test('members can upload and replace a current stage document using server controlled application and status IDs', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $type = WorkTravelDocumentType::factory()->create(['required_status_id' => $application->status->id]);
    $other = WorkTravelApplication::factory()->draft()->create();
    $this->actingAs($member)->post(route('gpa.travel.documents.store', $application), [
        'documents' => [$type->id => UploadedFile::fake()->image('first.png')], 'application_id' => $other->id, 'uploaded_status_id' => 999999,
    ])->assertRedirectToRoute('gpa.travel.documents', $application);
    $document = WorkTravelDocument::sole();
    $oldPath = $document->file_path;
    expect($document->application_id)->toBe($application->id);
    expect($document->uploaded_status_id)->toBe($application->status->id);
    expect($document->original_name)->toBe('first.png');
    expect(DB::table('work_travel_documents')->value('original_name'))->not->toContain('first.png');
    Storage::disk('local')->assertExists($oldPath);

    $this->post(route('gpa.travel.documents.store', $application), ['documents' => [$type->id => UploadedFile::fake()->image('replacement.png')]])->assertRedirect();

    $this->assertDatabaseCount('work_travel_documents', 1);
    expect($document->fresh()->original_name)->toBe('replacement.png');
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($document->fresh()->file_path);
});

test('previous stage documents stay visible but cannot be changed after the application advances', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $oldType = WorkTravelDocumentType::factory()->create(['document_name' => 'Registration Form', 'required_status_id' => $application->status->id]);
    $this->actingAs($member)->post(route('gpa.travel.documents.store', $application), ['documents' => [$oldType->id => UploadedFile::fake()->image('registration.png')]])->assertRedirect();
    $document = WorkTravelDocument::sole();
    $path = $document->file_path;
    $application->status()->associate(CodeWorkAndTravelApplicationStatus::where('code', 'awaiting_program_fee_payment')->sole());
    $application->save();
    $currentType = WorkTravelDocumentType::factory()->create(['document_name' => 'Passport', 'required_status_id' => $application->status->id]);
    $futureType = WorkTravelDocumentType::factory()->create(['document_name' => 'Flight Details', 'required_status_id' => CodeWorkAndTravelApplicationStatus::where('code', 'pre_departure')->value('id')]);

    $this->get(route('gpa.travel.documents', $application))->assertOk()->assertSee('registration.png')->assertSee('View only')
        ->assertSee('name="documents['.$currentType->id.']"', false)
        ->assertDontSee('name="documents['.$oldType->id.']"', false)
        ->assertDontSee('name="documents['.$futureType->id.']"', false);
    $this->post(route('gpa.travel.documents.store', $application), ['documents' => [$oldType->id => UploadedFile::fake()->image('changed.png')]])->assertForbidden();
    $this->get(route('gpa.travel.documents.file', [$application, $document]))->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get(route('gpa.travel.documents.file', [$application, $document, 'download' => 1]))->assertDownload('application-document.png');

    expect($document->fresh()->file_path)->toBe($path);
    Storage::disk('local')->assertExists($path);
    expect(Storage::disk('local')->allFiles())->toHaveCount(1);
});

test('future inactive unconfirmed and draft stage uploads are refused', function (string $state) {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    if ($state === 'draft') {
        $application->forceFill(['submitted_at' => null])->save();
    }
    if ($state === 'unconfirmed') {
        $application->forceFill(['confirmed_at' => null])->save();
    }
    $type = WorkTravelDocumentType::factory()->create(['required_status_id' => $state === 'future' ? CodeWorkAndTravelApplicationStatus::where('code', 'pre_departure')->value('id') : $application->status->id, 'is_active' => $state !== 'inactive']);

    $this->actingAs($member)->post(route('gpa.travel.documents.store', $application), ['documents' => [$type->id => UploadedFile::fake()->image('receipt.png')]])->assertForbidden();

    $this->assertDatabaseCount('work_travel_documents', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['future', 'inactive', 'unconfirmed', 'draft']);

test('invalid files do not create stage documents or leave files on disk', function (string $state) {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $type = WorkTravelDocumentType::factory()->create(['required_status_id' => $application->status->id]);
    $file = match ($state) {
        'missing' => null,
        'oversized' => UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'),
        'disguised' => UploadedFile::fake()->createWithContent('document.pdf', '<html>unsafe</html>')->mimeType('text/html'),
        default => UploadedFile::fake()->create('document.exe', 1, 'application/octet-stream'),
    };

    $this->actingAs($member)->postJson(route('gpa.travel.documents.store', $application), ['documents' => [$type->id => $file]])->assertUnprocessable()->assertJsonValidationErrors('documents.'.$type->id);

    $this->assertDatabaseCount('work_travel_documents', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['missing', 'oversized', 'disguised', 'executable']);

test('members cannot view download or upload another members application documents or cross-bind a document', function () {
    $member = User::factory()->for(Role::member())->create();
    $ownApplication = stageDocumentApplication($member);
    $other = WorkTravelDocument::factory()->create();

    $this->actingAs($member)->get(route('gpa.travel.documents', $other->application))->assertNotFound();
    $this->get(route('gpa.travel.documents.file', [$other->application, $other]))->assertNotFound();
    $this->get(route('gpa.travel.documents.file', [$ownApplication, $other]))->assertNotFound();
    $this->get(route('gpa.travel.documents.receipt', $other->application))->assertNotFound();
    $this->post(route('gpa.travel.documents.store', $other->application))->assertNotFound();
});

test('document routes require member sign in', function () {
    $document = WorkTravelDocument::factory()->create();

    $this->get(route('gpa.travel.documents', $document->application))->assertRedirectToRoute('gpa.account.login');
    $this->get(route('gpa.travel.documents.file', [$document->application, $document]))->assertRedirectToRoute('gpa.account.login');
    $this->post(route('gpa.travel.documents.store', $document->application))->assertRedirectToRoute('gpa.account.login');
});

test('other roles cannot use member document upload routes', function (string $role) {
    $user = User::factory()->for(Role::firstOrCreate(['code' => $role], ['name' => ucfirst($role)]))->create();
    $application = WorkTravelApplication::factory()->for($user, 'user')->create();
    $type = WorkTravelDocumentType::factory()->create();

    $this->actingAs($user)->get(route('gpa.travel.documents', $application))->assertForbidden();
    $this->post(route('gpa.travel.documents.store', $application))->assertForbidden();
})->with([Role::ADMIN, Role::AGENCY, Role::STAFF, Role::APPLICANT]);

test('admins can review stage documents with private previews while members cannot use the admin endpoint', function () {
    Storage::fake('local');
    $file = UploadedFile::fake()->createWithContent('passport.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
    $path = $file->store('work-travel/documents', 'local');
    $document = WorkTravelDocument::factory()->create(['file_path' => $path, 'original_name' => '<script>alert(1)</script>.pdf']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.travel.show', $document->application))->assertOk()->assertSee('<script>alert(1)</script>.pdf')->assertDontSee('<script>alert(1)</script>', false)->assertDontSee($path);
    $response = $this->get(route('admin.travel.documents.file', [$document->application, $document]));
    $response->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent($file->getContent());
    expect($response->headers->get('Cache-Control'))->toContain('no-store', 'private');
    $member = User::factory()->for(Role::member())->create();
    $this->actingAs($member)->get(route('admin.travel.documents.file', [$document->application, $document]))->assertForbidden();
    Storage::disk('local')->assertExists($path);
});

test('PDF files can be uploaded for the current stage and previewed privately', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $type = WorkTravelDocumentType::factory()->create(['required_status_id' => $application->status->id]);
    $file = UploadedFile::fake()->createWithContent('registration.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");

    $this->actingAs($member)->post(route('gpa.travel.documents.store', $application), ['documents' => [$type->id => $file]])->assertRedirect();

    $document = WorkTravelDocument::sole();
    $this->get(route('gpa.travel.documents.file', [$application, $document]))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertStreamedContent($file->getContent());
    Storage::disk('local')->assertExists($document->file_path);
});

test('missing files return 404 and unsafe file contents are never previewed inline', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $document = WorkTravelDocument::factory()->for($application, 'application')->create(['file_path' => 'work-travel/disguised.pdf']);

    $this->actingAs($member)->get(route('gpa.travel.documents.file', [$application, $document]))->assertNotFound();
    Storage::disk('local')->put($document->file_path, '<html><script>alert(1)</script></html>');
    $this->get(route('gpa.travel.documents.file', [$application, $document]))->assertStatus(415);
    $this->get(route('gpa.travel.documents.file', [$application, $document, 'download' => 1]))->assertDownload('application-document.bin')->assertHeader('Content-Type', 'application/octet-stream');

    Storage::disk('local')->assertExists($document->file_path);
});

test('a single form submits multiple current stage documents together', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $types = WorkTravelDocumentType::factory()->count(2)->create(['required_status_id' => $application->status->id]);
    $this->actingAs($member)->get(route('gpa.travel.documents', $application))->assertOk()
        ->assertSee('name="documents['.$types[0]->id.']"', false)->assertSee('name="documents['.$types[1]->id.']"', false)->assertSeeText('Submit documents');

    $this->post(route('gpa.travel.documents.store', $application), ['documents' => [
        $types[0]->id => UploadedFile::fake()->image('registration.png'),
        $types[1]->id => UploadedFile::fake()->image('terms.png'),
    ]])->assertRedirectToRoute('gpa.travel.documents', $application);

    $this->assertDatabaseCount('work_travel_documents', 2);
    foreach ($types as $type) {
        $this->assertDatabaseHas('work_travel_documents', ['application_id' => $application->id, 'document_type_id' => $type->id, 'uploaded_status_id' => $application->status->id]);
    }
    expect(Storage::disk('local')->allFiles())->toHaveCount(2);
});

test('a batch containing a previous stage document cannot alter any records or stored files', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $current = WorkTravelDocumentType::factory()->create(['required_status_id' => $application->status->id]);
    $old = WorkTravelDocumentType::factory()->create(['required_status_id' => CodeWorkAndTravelApplicationStatus::where('code', 'registered')->value('id')]);
    $path = UploadedFile::fake()->image('saved.png')->store('work-travel/existing', 'local');
    $document = WorkTravelDocument::factory()->for($application, 'application')->create(['document_type_id' => $old->id, 'uploaded_status_id' => $old->required_status_id, 'file_path' => $path]);

    $this->actingAs($member)->post(route('gpa.travel.documents.store', $application), ['documents' => [
        $current->id => UploadedFile::fake()->image('current.png'),
        $old->id => UploadedFile::fake()->image('forbidden.png'),
    ]])->assertForbidden();

    $this->assertDatabaseCount('work_travel_documents', 1);
    expect($document->fresh()->file_path)->toBe($path);
    expect(Storage::disk('local')->allFiles())->toBe([$path]);
});

test('a batch with an invalid file leaves existing documents untouched', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $types = WorkTravelDocumentType::factory()->count(2)->create(['required_status_id' => $application->status->id]);
    $path = UploadedFile::fake()->image('saved.png')->store('work-travel/existing', 'local');
    $document = WorkTravelDocument::factory()->for($application, 'application')->create(['document_type_id' => $types[0]->id, 'uploaded_status_id' => $application->status->id, 'file_path' => $path]);

    $this->actingAs($member)->postJson(route('gpa.travel.documents.store', $application), ['documents' => [
        $types[0]->id => UploadedFile::fake()->image('replacement.png'),
        $types[1]->id => UploadedFile::fake()->create('unsafe.exe', 1, 'application/octet-stream'),
    ]])->assertUnprocessable()->assertJsonValidationErrors('documents.'.$types[1]->id);

    $this->assertDatabaseCount('work_travel_documents', 1);
    expect($document->fresh()->file_path)->toBe($path);
    expect(Storage::disk('local')->allFiles())->toBe([$path]);
});

test('submitting without selecting a file returns a validation error', function () {
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);

    $this->actingAs($member)->postJson(route('gpa.travel.documents.store', $application), [])->assertUnprocessable()->assertJsonValidationErrors('documents');

    $this->assertDatabaseCount('work_travel_documents', 0);
});

test('validation errors name the document and point back to the upload form', function () {
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $type = WorkTravelDocumentType::factory()->create(['document_name' => 'Registration Form', 'required_status_id' => $application->status->id]);
    $file = UploadedFile::fake()->create('invalid.exe', 1, 'application/octet-stream');

    $this->actingAs($member)->from('https://untrusted.example/')->post(route('gpa.travel.documents.store', $application), ['documents' => [$type->id => $file]])
        ->assertRedirectToRoute('gpa.travel.documents', $application)->assertSessionHasErrors(['documents.'.$type->id => 'Registration Form must be a PDF, JPG, PNG or WebP file.']);
    $this->withCookie(config('session.cookie'), session()->getId())->get(route('gpa.travel.documents', $application))->assertOk()->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="document-'.$type->id.'-error"', false)
        ->assertSeeText('Registration Form must be a PDF, JPG, PNG or WebP file.')
        ->assertDontSeeText('Please check the following:');

    $this->assertDatabaseCount('work_travel_documents', 0);
});

test('invalid document identifiers are rejected without creating records or files', function (string $key) {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);

    $this->actingAs($member)->post(route('gpa.travel.documents.store', $application), ['documents' => [$key => UploadedFile::fake()->image('document.png')]])->assertForbidden();

    $this->assertDatabaseCount('work_travel_documents', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['malformed' => '../invalid', 'noncanonical' => '01', 'zero' => '0', 'unknown' => '999999']);

test('a storage failure rolls back all document changes removes partial files and returns a safe retry message', function (bool $json) {
    $disk = Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $types = WorkTravelDocumentType::factory()->count(2)->create(['required_status_id' => $application->status->id]);
    $oldPath = UploadedFile::fake()->image('saved.png')->store('work-travel/existing', 'local');
    $saved = WorkTravelDocument::factory()->for($application, 'application')->create(['document_type_id' => $types[0]->id, 'uploaded_status_id' => $application->status->id, 'file_path' => $oldPath]);
    $proxy = Mockery::mock($disk);
    $writes = 0;
    $proxy->shouldReceive('putFileAs')->twice()->andReturnUsing(function (...$arguments) use ($disk, &$writes) {
        $path = $disk->putFileAs(...$arguments);
        if (++$writes === 2) {
            throw new RuntimeException('Storage failed: secret/internal/path');
        }

        return $path;
    });
    Storage::shouldReceive('disk')->with('local')->andReturn($proxy);
    Exceptions::fake();
    $payload = ['documents' => [$types[0]->id => UploadedFile::fake()->image('replacement.png'), $types[1]->id => UploadedFile::fake()->image('second.png')]];
    $this->actingAs($member);

    if ($json) {
        $this->postJson(route('gpa.travel.documents.store', $application), $payload)->assertStatus(503)
            ->assertJsonPath('message', 'We couldn’t save your documents. Your saved files are unchanged. Please select your files and try again.')
            ->assertDontSee('secret/internal/path');
    } else {
        $this->post(route('gpa.travel.documents.store', $application), $payload)->assertRedirectToRoute('gpa.travel.documents', $application)
            ->assertSessionHasErrors(['documents' => 'We couldn’t save your documents. Your saved files are unchanged. Please select your files and try again.']);
    }

    Exceptions::assertReported(RuntimeException::class);
    $this->assertDatabaseCount('work_travel_documents', 1);
    expect($saved->fresh()->file_path)->toBe($oldPath);
    expect($disk->allFiles())->toBe([$oldPath]);
})->with([false, true]);

test('document download paths cannot escape the work travel storage area', function (string $path) {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $document = WorkTravelDocument::factory()->for($application, 'application')->create(['file_path' => $path]);
    Storage::disk('local')->put('forms/private.txt', 'unrelated confidential file');

    $this->actingAs($member)->get(route('gpa.travel.documents.file', [$application, $document, 'download' => 1]))
        ->assertNotFound()->assertDontSee('unrelated confidential file')->assertDontSee($path);

    Storage::disk('local')->assertExists('forms/private.txt');
})->with(['forms/private.txt', 'work-travel/../forms/private.txt', 'work-travel/..\\forms/private.txt']);

test('guest document requests require sign in before revealing whether an application exists', function () {
    $application = WorkTravelApplication::factory()->draft()->create();

    foreach ([$application->id, 999999] as $id) {
        $this->get(route('gpa.travel.documents', $id))->assertRedirectToRoute('gpa.account.login');
        $this->getJson(route('gpa.travel.documents', $id))->assertUnauthorized()->assertJsonPath('message', 'Please log in to your member account.');
    }
});

test('upload validation uses the actual uploaded file even when a text input has the same field name', function () {
    Storage::fake('local');
    $member = User::factory()->for(Role::member())->create();
    $application = stageDocumentApplication($member);
    $type = WorkTravelDocumentType::factory()->create(['document_name' => 'Registration Form', 'required_status_id' => $application->status->id]);
    $file = UploadedFile::fake()->create('unsafe.exe', 1, 'application/octet-stream');

    $this->actingAs($member)->call('POST', route('gpa.travel.documents.store', $application), ['documents' => ''], [], ['documents' => [$type->id => $file]], ['HTTP_ACCEPT' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('documents.'.$type->id);

    $this->assertDatabaseCount('work_travel_documents', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});
