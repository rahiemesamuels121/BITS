<?php

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(TestCase::class);

test('browser errors explain the problem without displaying internal exception details', function (int $status, string $heading) {
    config(['app.debug' => false]);
    Route::get('/test-error-page', fn () => abort($status, 'SQLSTATE secret/internal/document-path'));

    $this->get('/test-error-page')->assertStatus($status)->assertSeeText($heading)
        ->assertSee(route('home'), false)->assertSeeText('Contact GPA')
        ->assertDontSee('SQLSTATE')->assertDontSee('secret/internal');
})->with([
    [403, 'This action isn’t available'],
    [404, 'We couldn’t find that page or file'],
    [413, 'That upload is too large'],
    [415, 'This file can’t be previewed'],
    [419, 'Your session has expired'],
    [429, 'Let’s pause for a moment'],
    [500, 'Something didn’t go as planned'],
    [503, 'We’re temporarily unavailable'],
]);

test('throttled responses retain their retry header and HTTP status', function () {
    Route::get('/test-throttled-page', fn () => abort(429, '', ['Retry-After' => 60]));

    $this->get('/test-throttled-page')->assertStatus(429)->assertHeader('Retry-After', '60')->assertSeeText('Wait a minute');
});
