<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->index();
            $table->longText('registration_details')->nullable();
        });
        DB::table('work_travel_applications')->where(function ($query) {
            $query->whereNotNull('application')->orWhereExists(function ($review) {
                $review->selectRaw('1')->from('work_travel_reviews')->whereColumn('application_id', 'work_travel_applications.id');
            });
        })->update(['submitted_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        if (DB::table('work_travel_applications')->whereNotNull('registration_details')->orWhereNull('submitted_at')->exists()) {
            throw new RuntimeException('Registered applications contain data that this rollback would remove. Restore a backup or migrate forward.');
        }
        Schema::table('work_travel_applications', function (Blueprint $table) {
            $table->dropIndex(['submitted_at']);
            $table->dropColumn(['submitted_at', 'registration_details']);
        });
    }
};
