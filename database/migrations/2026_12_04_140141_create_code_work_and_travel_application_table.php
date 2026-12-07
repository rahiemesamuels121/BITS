<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_work_and_travel_application', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('year')->unique();
            $table->dateTime('starts_at')->nullable();
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->timestamps();
        });
        DB::table('code_work_and_travel_application')->insert([
            'name' => 'Work & Travel 2027', 'year' => 2027, 'starts_at' => '2027-07-01 00:00:00', 'duration_months' => 12,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->foreignId('code_work_and_travel_application_id')->nullable();
            $table->foreign('code_work_and_travel_application_id', 'wt_applications_intake_fk')->references('id')->on('code_work_and_travel_application')->restrictOnDelete();
        });
        foreach (DB::table('work_travel_applications')->distinct()->pluck('year') as $year) {
            DB::table('code_work_and_travel_application')->insertOrIgnore([
                'year' => $year, 'name' => 'Work & Travel '.$year, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $intakeId = DB::table('code_work_and_travel_application')->where('year', $year)->value('id');
            DB::table('work_travel_applications')->where('year', $year)->update(['code_work_and_travel_application_id' => $intakeId]);
        }
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('code_work_and_travel_application_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['code_work_and_travel_application_id'] : 'wt_applications_intake_fk');
            $table->dropColumn('code_work_and_travel_application_id');
        });
        Schema::dropIfExists('code_work_and_travel_application');
    }
};
