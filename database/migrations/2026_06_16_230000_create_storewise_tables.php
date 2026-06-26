<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('department_code', 30)->unique();
            $table->string('department_name', 150);
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('program_code', 30)->unique();
            $table->string('program_name', 150);
            $table->string('level_type', 30);
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('school_years', function (Blueprint $table) {
            $table->id();
            $table->string('school_year', 20)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 10)->default('Open');
            $table->timestamps();
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->string('term_code', 30);
            $table->string('term_name', 50);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 10)->default('Open');
            $table->unique(['school_year_id', 'term_code']);
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('subject_code', 30)->unique();
            $table->string('subject_name', 150)->index();
            $table->string('description', 255)->nullable();
            $table->decimal('units', 5, 2)->default(0);
            $table->string('subject_type', 30)->default('Lecture');
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->string('section_code', 30)->unique();
            $table->string('section_name', 100);
            $table->unsignedSmallInteger('year_level');
            $table->unsignedInteger('capacity')->default(0);
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_code', 30)->unique();
            $table->string('room_name', 100);
            $table->string('room_type', 30)->nullable();
            $table->unsignedInteger('capacity')->default(0);
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('faculty', function (Blueprint $table) {
            $table->id();
            $table->string('employee_no', 30)->unique();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email', 150)->nullable()->index();
            $table->string('contact_no', 30)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('grading_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->string('period_code', 30);
            $table->string('period_name', 100);
            $table->decimal('weight_percent', 5, 2)->default(0);
            $table->string('status', 10)->default('Open');
            $table->unique(['term_id', 'period_code']);
            $table->timestamps();
        });

        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('fee_code', 30)->unique();
            $table->string('fee_name', 150);
            $table->string('fee_category', 30);
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('year_level')->nullable();
            $table->foreignId('fee_type_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('calculation_type', 30)->default('Fixed');
            $table->string('status', 10)->default('Active');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 100)->index();
            $table->string('auditable_type', 150)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('fee_schedules');
        Schema::dropIfExists('fee_types');
        Schema::dropIfExists('grading_periods');
        Schema::dropIfExists('faculty');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('school_years');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('departments');
    }
};
