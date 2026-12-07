<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'interview_placement' => ['Interview & Job Placement', 50, 'Complete your interview, job offer and sponsor documents.'],
            'visa_processing' => ['Visa Processing', 60, 'Follow GPA’s instructions for your visa application and embassy appointment.'],
            'pre_departure' => ['Pre-Departure', 70, 'Complete your pre-departure requirements and upload your flight details.'],
            'ready_to_travel' => ['Ready to Travel', 80, 'Your programme requirements have been completed. Prepare for your journey.'],
        ] as $code => [$name, $order, $description]) {
            DB::table('code_work_and_travel_application_status')->insertOrIgnore(['code' => $code, 'name' => $name, 'sort_order' => $order, 'description' => $description, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('work_travel_document_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('legacy_document_type_id')->nullable()->unique();
            $table->string('document_code', 60)->unique();
            $table->string('document_name', 150);
            $table->unsignedTinyInteger('legacy_required_stage_id')->nullable();
            $table->foreignId('required_status_id')->constrained('code_work_and_travel_application_status')->restrictOnDelete();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_travel_document_types');
    }
};
