<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('portal_user_id')->nullable()->after('status')->unique()->constrained('users')->nullOnDelete();
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->foreignId('portal_user_id')->nullable()->after('is_portal_allowed')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guardians', function (Blueprint $table) {
            $table->dropForeign(['portal_user_id']);
            $table->dropColumn('portal_user_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['portal_user_id']);
            $table->dropUnique(['portal_user_id']);
            $table->dropColumn('portal_user_id');
        });
    }
};
