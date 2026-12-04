<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('form_submissions')->delete();
            DB::table('contract_user')->delete();
            DB::table('sessions')->delete();
            DB::table('password_reset_tokens')->delete();
            DB::table('forms')->update(['current_published_version_id' => null]);
            DB::table('form_versions')->delete();
            DB::table('form_fields')->delete();
            DB::table('forms')->delete();
        });

        Schema::table('forms', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('form_versions', fn (Blueprint $table) => $table->dropForeign(['published_by']));
        Schema::table('form_submissions', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('contract_user', fn (Blueprint $table) => $table->dropForeign(['user_id']));

        Schema::drop('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('username')->nullable()->unique();
            $table->string('password');
            $table->timestamp('last_login')->nullable();
            $table->timestamps();
            $table->string('forget_password_token')->nullable();
            $table->boolean('verified_status')->default(false);
            $table->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete();

            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->string('google_id')->nullable()->unique();
        });

        Schema::table('forms', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('form_versions', function (Blueprint $table) {
            $table->foreign('published_by')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('contract_user', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This migration permanently removes account data and cannot be rolled back.');
    }
};
