<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('multiple programs can belong to the same category', function () {
    $categoryId = DB::table('code_program_type')->insertGetId(['name' => 'Education']);

    DB::table('programs')->insert([
        ['name' => 'Leadership Training', 'code_program_type_id' => $categoryId],
        ['name' => 'Business Training', 'code_program_type_id' => $categoryId],
    ]);

    $this->assertDatabaseHas('programs', ['name' => 'Leadership Training', 'code_program_type_id' => $categoryId]);
    $this->assertDatabaseHas('programs', ['name' => 'Business Training', 'code_program_type_id' => $categoryId]);
});

test('a program requires an existing category', function (?int $categoryId) {
    $this->expectException(QueryException::class);

    DB::table('programs')->insert(['name' => 'Leadership Training', 'code_program_type_id' => $categoryId]);
})->with(['no category' => null, 'nonexistent category' => 999999]);

test('a category used by a program cannot be deleted', function () {
    $categoryId = DB::table('code_program_type')->insertGetId(['name' => 'Education']);
    DB::table('programs')->insert(['name' => 'Leadership Training', 'code_program_type_id' => $categoryId]);
    $this->expectException(QueryException::class);

    DB::table('code_program_type')->where('id', $categoryId)->delete();
});
