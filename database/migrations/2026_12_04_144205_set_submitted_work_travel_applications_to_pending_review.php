<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('code_work_and_travel_application_status')->insertOrIgnore([
                'code' => 'pending_review', 'name' => 'Pending review', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $pendingReviewId = DB::table('code_work_and_travel_application_status')->where('code', 'pending_review')->value('id');
            $submittedId = DB::table('code_work_and_travel_application_status')->where('code', 'submitted')->value('id');
            if ($submittedId !== null) {
                DB::table('work_travel_applications')->whereNotNull('submitted_at')
                    ->where('code_work_and_travel_application_status_id', $submittedId)
                    ->update(['code_work_and_travel_application_status_id' => $pendingReviewId]);
            }
        });
    }

    /** Existing review decisions are retained when rolling back. */
    public function down(): void {}
};
