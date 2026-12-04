<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_type')->default('individual');
            $table->string('organization')->nullable();
            $table->string('telephone', 60)->nullable();
            $table->text('address')->nullable();
        });
        Schema::table('programs', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable()->index();
        });
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('short_description')->nullable();
            $table->string('hyperlink', 2048)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->string('title')->nullable();
            $table->text('body');
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });
        Schema::create('program_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->text('details');
            $table->timestamps();
            $table->unique(['user_id', 'program_id']);
        });
        Schema::create('work_travel_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->longText('application');
            $table->longText('payment');
            $table->string('receipt_path');
            $table->json('stages');
            $table->timestamps();
            $table->unique(['user_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_travel_applications');
        Schema::dropIfExists('program_registrations');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('articles');
        Schema::table('programs', fn (Blueprint $table) => $table->dropColumn('starts_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['account_type', 'organization', 'telephone', 'address']));
    }
};
