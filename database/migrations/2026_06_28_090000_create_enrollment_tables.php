<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_headers', function (Blueprint $table) {
            $table->id();
            $table->string('enrollment_no', 30)->unique();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $table->date('enrollment_date')->index();
            $table->string('year_level', 20)->nullable();
            $table->decimal('total_units', 6, 2)->default(0);
            $table->string('status', 20)->default('Enrolled')->index();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'term_id', 'status'], 'student_term_status_index');
        });

        Schema::create('enrollment_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_header_id')->constrained('enrollment_headers')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->decimal('units', 6, 2)->default(0);
            $table->string('status', 20)->default('Enrolled');
            $table->timestamps();

            $table->unique(['enrollment_header_id', 'subject_id'], 'enrollment_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_subjects');
        Schema::dropIfExists('enrollment_headers');
    }
};
