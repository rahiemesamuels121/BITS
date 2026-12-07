<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_travel_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('work_travel_applications')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('work_travel_document_types')->restrictOnDelete();
            $table->foreignId('uploaded_status_id')->constrained('code_work_and_travel_application_status')->restrictOnDelete();
            $table->string('file_path', 500);
            $table->text('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
            $table->unique(['application_id', 'document_type_id'], 'work_travel_documents_application_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_travel_documents');
    }
};
