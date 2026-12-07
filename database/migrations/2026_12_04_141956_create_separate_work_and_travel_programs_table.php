<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('work_travel_intakes', 'work_and_travel_programs');
        Schema::table('work_and_travel_programs', function (Blueprint $table) {
            $table->renameColumn('duration_months', 'duration');
        });
        Schema::table('work_and_travel_programs', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->foreignId('code_program_type_id')->nullable();
            $table->foreign('code_program_type_id', 'wt_programs_category_fk')->references('id')->on('code_program_type')->restrictOnDelete();
            $table->string('duration_unit', 6)->default('days');
            $table->index('starts_at');
        });
        DB::table('code_program_type')->insertOrIgnore(['name' => 'Youth Mobility and Travel Education']);
        $category = DB::table('code_program_type')->where('name', 'Youth Mobility and Travel Education')->value('id');
        DB::table('work_and_travel_programs')->update(['code_program_type_id' => $category, 'duration_unit' => 'months']);
        Schema::table('work_and_travel_programs', function (Blueprint $table) {
            $table->unsignedBigInteger('code_program_type_id')->nullable(false)->change();
        });
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->renameColumn('work_travel_intake_id', 'work_and_travel_program_id');
        });
    }

    public function down(): void
    {
        if (DB::table('work_and_travel_programs')->where('duration_unit', '!=', 'months')->whereNotNull('duration')->exists()) {
            throw new RuntimeException('Programmes with non-month durations cannot be converted back to intakes without losing their schedule.');
        }
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->renameColumn('work_and_travel_program_id', 'work_travel_intake_id');
        });
        Schema::table('work_and_travel_programs', function (Blueprint $table) {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['code_program_type_id'] : 'wt_programs_category_fk');
            $table->dropIndex(['starts_at']);
            $table->dropColumn(['description', 'code_program_type_id', 'duration_unit']);
        });
        Schema::table('work_and_travel_programs', function (Blueprint $table) {
            $table->renameColumn('duration', 'duration_months');
        });
        Schema::rename('work_and_travel_programs', 'work_travel_intakes');
    }
};
