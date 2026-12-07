<?php

use App\Models\CodePaymentType;
use Database\Seeders\CodePaymentTypeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('initial payment types are seeded once and custom types remain available', function () {
    $custom = CodePaymentType::factory()->create();
    $this->seed(CodePaymentTypeSeeder::class);
    $initialIds = CodePaymentType::query()->orderBy('id')->pluck('id')->all();

    $this->seed(CodePaymentTypeSeeder::class);

    $this->assertDatabaseCount('code_payment_type', 3);
    $this->assertDatabaseHas('code_payment_type', ['code' => 'registration', 'name' => 'Registration']);
    $this->assertDatabaseHas('code_payment_type', ['code' => 'program_fee', 'name' => 'Program fee']);
    $this->assertModelExists($custom);
    expect(CodePaymentType::query()->orderBy('id')->pluck('id')->all())->toBe($initialIds);
});

test('payment types are stored in the lookup table with database generated ids', function () {
    $attributes = CodePaymentType::factory()->raw();

    $type = CodePaymentType::create($attributes + ['id' => 999999]);

    expect($type->id)->toBeGreaterThan(0)->not->toBe(999999);
    $this->assertDatabaseHas('code_payment_type', ['id' => $type->id] + $attributes);
});

test('payment type codes must be unique', function () {
    $type = CodePaymentType::factory()->create();

    $this->expectException(QueryException::class);
    CodePaymentType::factory()->create(['code' => $type->code]);
});
