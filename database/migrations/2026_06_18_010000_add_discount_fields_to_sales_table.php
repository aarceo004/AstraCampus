<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // StoreWise sales fields are intentionally not part of AstraCampus.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: retained only to preserve the copied migration sequence.
    }
};
