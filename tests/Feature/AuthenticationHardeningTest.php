<?php

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admin login errors and client login errors cannot be cached', function () {
    foreach (['/admin/login', '/admin/clients/999999/edit', '/admin/missing'] as $path) {
        $response = $this->get($path);
        expect($response->headers->get('Cache-Control'))->toContain('no-store');
        $response->assertHeader('Pragma', 'no-cache');
    }

    $response = $this->post(route('client.login.store'), ['email' => 'missing@example.com', 'password' => 'incorrect']);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('client sessions store a keyed fingerprint instead of a password hash', function () {
    $client = Client::factory()->create();

    $this->post(route('client.login.store'), ['email' => $client->email, 'password' => 'client-password-123'])
        ->assertRedirectToRoute('dashboard')->assertSessionMissing('auth.client_password');

    expect(session('auth.client_fingerprint'))->toBeString()->toHaveLength(64)->not->toBe($client->password);
    $this->get(route('dashboard'))->assertOk();
});

test('guest admin requests are authenticated before private route models are resolved', function () {
    $this->get('/admin/clients/999999/edit')->assertRedirectToRoute('admin.login');
});

test('nonadmins cannot discover private records through route binding differences', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin/clients/999999/edit')->assertForbidden();
    $this->get('/admin/forms/999999/edit')->assertForbidden();
    $this->put('/admin/contracts/999999', [])->assertForbidden();
});
