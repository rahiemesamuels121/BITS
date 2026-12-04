<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('multiple services can belong to the same category', function () {
    $categoryId = DB::table('code_service_type')->insertGetId(['name' => 'Education']);

    DB::table('services')->insert([
        ['name' => 'Brand Strategy', 'code_service_type_id' => $categoryId],
        ['name' => 'Communication Training', 'code_service_type_id' => $categoryId],
    ]);

    $this->assertDatabaseHas('services', ['name' => 'Brand Strategy', 'code_service_type_id' => $categoryId]);
    $this->assertDatabaseHas('services', ['name' => 'Communication Training', 'code_service_type_id' => $categoryId]);
});

test('a service requires an existing category', function (?int $categoryId) {
    $this->expectException(QueryException::class);

    DB::table('services')->insert(['name' => 'Brand Strategy', 'code_service_type_id' => $categoryId]);
})->with(['no category' => null, 'nonexistent category' => 999999]);

test('a category used by a service cannot be deleted', function () {
    $categoryId = DB::table('code_service_type')->insertGetId(['name' => 'Education']);
    DB::table('services')->insert(['name' => 'Brand Strategy', 'code_service_type_id' => $categoryId]);
    $this->expectException(QueryException::class);

    DB::table('code_service_type')->where('id', $categoryId)->delete();
});

test('guests can see services with their categories and escaped descriptions', function () {
    Http::preventStrayRequests();
    $categoryId = DB::table('code_service_type')->insertGetId(['name' => '<script>category()</script>']);
    DB::table('services')->insert([
        ['name' => 'Brand Strategy', 'description' => 'Build a consistent brand.', 'code_service_type_id' => $categoryId],
        ['name' => '<script>service()</script>', 'description' => '<script>description()</script>', 'code_service_type_id' => $categoryId],
    ]);

    $response = $this->get(route('gpa.services'));

    $response->assertOk()
        ->assertViewIs('gpa.services')
        ->assertSeeText('2 services available')
        ->assertSeeText('Brand Strategy')
        ->assertSeeText('Build a consistent brand.')
        ->assertSee('<script>category()</script>')
        ->assertDontSee('<script>category()</script>', false)
        ->assertSee('<script>service()</script>')
        ->assertDontSee('<script>service()</script>', false)
        ->assertSee('<script>description()</script>')
        ->assertDontSee('<script>description()</script>', false);
    $this->assertGuest();
    Http::assertNothingSent();
});

test('the public services page is empty when only categories exist', function () {
    Http::preventStrayRequests();
    DB::table('code_service_type')->insert(['name' => 'Brand building and communication']);

    $response = $this->get(route('gpa.services'));

    $response->assertOk()
        ->assertSeeText('Services coming soon')
        ->assertSeeText('There are no services to show right now.')
        ->assertDontSeeText('Headphones');
    Http::assertNothingSent();
});
