<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('username')->nullable()->unique();
            $table->timestamp('last_login')->nullable();
            $table->string('forget_password_token')->nullable();
            $table->boolean('verified_status')->default(false);
        });

        DB::table('users')->whereNotNull('email_verified_at')->update(['verified_status' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'first_name', 'last_name', 'username', 'last_login', 'forget_password_token', 'verified_status',
            ]);
        });
    }
};
