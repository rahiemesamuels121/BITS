<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_travel_personal_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('first_name')->nullable();
            $table->longText('middle_name')->nullable();
            $table->longText('last_name')->nullable();
            $table->longText('date_of_birth')->nullable();
            $table->longText('parish_of_birth')->nullable();
            $table->longText('home_address')->nullable();
            $table->longText('email')->nullable();
            $table->longText('cell_phone')->nullable();
            $table->longText('home_phone')->nullable();
            $table->longText('gender')->nullable();
            $table->longText('instagram')->nullable();
            $table->longText('facebook')->nullable();
            $table->longText('tiktok')->nullable();
            $table->longText('other_social_media')->nullable();
            $table->timestamps();
        });

        Schema::create('work_travel_university_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('university')->nullable();
            $table->longText('school_address')->nullable();
            $table->longText('programme_of_study')->nullable();
            $table->longText('academic_year')->nullable();
            $table->longText('departure_date')->nullable();
            $table->longText('return_date')->nullable();
            $table->timestamps();
        });

        Schema::create('work_travel_programme_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('previous_j1')->nullable();
            $table->longText('previous_j1_details')->nullable();
            $table->longText('previous_j1_count')->nullable();
            $table->longText('overseas_sponsors')->nullable();
            $table->longText('local_agency')->nullable();
            $table->longText('passport_number')->nullable();
            $table->longText('ssn')->nullable();
            $table->longText('visa_refused')->nullable();
            $table->longText('visa_refused_category')->nullable();
            $table->longText('participation_summary')->nullable();
            $table->timestamps();
        });

        Schema::create('work_travel_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('all_acknowledgements_approved')->nullable();
            $table->longText('applicant_signature')->nullable();
            $table->longText('signature_date')->nullable();
            $table->longText('initials')->nullable();
            $table->timestamps();
        });

        Schema::create('work_travel_emergency_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('name')->nullable();
            $table->longText('relation')->nullable();
            $table->longText('address')->nullable();
            $table->longText('phone')->nullable();
            $table->longText('email')->nullable();
            $table->unsignedTinyInteger('contact_number');
            $table->unique(['application_id', 'contact_number'], 'wt_emergency_application_contact_unique');
            $table->timestamps();
        });

        Schema::create('work_travel_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('amount_paid')->nullable();
            $table->longText('currency_code')->nullable();
            $table->longText('payment_reference')->nullable();
            $table->longText('submitted_at')->nullable();
            $table->longText('notes')->nullable();
            $table->string('receipt_path')->nullable();
            $table->timestamps();
        });

        Schema::create('work_travel_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('additional_data')->nullable();
            $table->longText('additional_payment_data')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->longText('application')->nullable()->change();
            $table->longText('payment')->nullable()->change();
            $table->string('receipt_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        $tables = ['work_travel_personal_details', 'work_travel_university_details', 'work_travel_programme_details', 'work_travel_acknowledgements', 'work_travel_emergency_contacts', 'work_travel_payments', 'work_travel_reviews'];
        foreach ($tables as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException('Step tables contain applications. Restore a backup or migrate forward instead of dropping saved data.');
            }
        }
        foreach (array_reverse($tables) as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->longText('application')->nullable(false)->change();
            $table->longText('payment')->nullable(false)->change();
            $table->string('receipt_path')->nullable(false)->change();
        });
    }
};
