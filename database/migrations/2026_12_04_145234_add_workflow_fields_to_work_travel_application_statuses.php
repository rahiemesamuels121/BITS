<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('code_work_and_travel_application_status', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort_order')->nullable()->unique();
            $table->text('description')->nullable();
        });
        foreach ([
            'pending_review' => ['Pending review', 10, 'GPA is reviewing your submitted application. An administrator must confirm it before it can progress.'],
            'registered' => ['Registered', 20, 'Your Work & Travel application has been confirmed by an administrator.'],
            'awaiting_registration_document' => ['Awaiting registration document', 30, 'Follow GPA’s instructions to provide the registration document requested for your application.'],
            'awaiting_program_fee_payment' => ['Awaiting program fee payment', 40, 'GPA is awaiting your programme fee payment and the supporting payment document.'],
        ] as $code => [$name, $order, $description]) {
            DB::table('code_work_and_travel_application_status')->insertOrIgnore(['code' => $code, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('code_work_and_travel_application_status')->where('code', $code)->update(['sort_order' => $order, 'description' => $description]);
        }
    }

    public function down(): void
    {
        Schema::table('code_work_and_travel_application_status', function (Blueprint $table) {
            $table->dropUnique(['sort_order']);
            $table->dropColumn(['sort_order', 'description']);
        });
    }
};
