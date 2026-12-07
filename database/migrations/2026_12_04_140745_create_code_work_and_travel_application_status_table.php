<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('code_work_and_travel_application', 'work_travel_intakes');
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->renameColumn('code_work_and_travel_application_id', 'work_travel_intake_id');
        });
        Schema::create('code_work_and_travel_application_status', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });
        foreach (['registered' => 'Registered', 'submitted' => 'Submitted'] as $code => $name) {
            DB::table('code_work_and_travel_application_status')->insert(['code' => $code, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->foreignId('code_work_and_travel_application_status_id')->nullable();
            $table->foreign('code_work_and_travel_application_status_id', 'wt_applications_status_fk')->references('id')->on('code_work_and_travel_application_status')->restrictOnDelete();
        });
        foreach (['registered', 'submitted'] as $code) {
            $statusId = DB::table('code_work_and_travel_application_status')->where('code', $code)->value('id');
            $query = DB::table('work_travel_applications');
            if ($code === 'submitted') {
                $query->whereNotNull('submitted_at');
            } else {
                $query->whereNull('submitted_at');
            }
            $query->update(['code_work_and_travel_application_status_id' => $statusId]);
        }
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('code_work_and_travel_application_status_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['code_work_and_travel_application_status_id'] : 'wt_applications_status_fk');
            $table->dropColumn('code_work_and_travel_application_status_id');
        });
        Schema::dropIfExists('code_work_and_travel_application_status');
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->renameColumn('work_travel_intake_id', 'code_work_and_travel_application_id');
        });
        Schema::rename('work_travel_intakes', 'code_work_and_travel_application');
    }
};
