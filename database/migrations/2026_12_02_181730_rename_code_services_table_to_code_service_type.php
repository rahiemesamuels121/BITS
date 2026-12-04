<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('code_services', 'code_service_type');
    }

    public function down(): void
    {
        Schema::rename('code_service_type', 'code_services');
    }
};
