<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('services', 'code_services');
    }

    public function down(): void
    {
        Schema::rename('code_services', 'services');
    }
};
