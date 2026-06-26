<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_no', 30)->unique();
            $table->string('first_name', 100)->index();
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100)->index();
            $table->string('suffix', 20)->nullable();
            $table->date('birth_date')->index();
            $table->string('sex', 10);
            $table->string('civil_status', 20)->nullable();
            $table->string('nationality', 50)->nullable();
            $table->string('religion', 50)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('student_type', 30)->default('New');
            $table->string('status', 20)->default('Active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('student_addresses', function (Blueprint $table) {
            $table->id(); $table->foreignId('student_id')->constrained()->cascadeOnDelete(); $table->string('address_type', 20)->default('Home'); $table->string('address_line', 255); $table->string('barangay', 100)->nullable(); $table->string('city', 100)->nullable(); $table->string('province', 100)->nullable(); $table->string('zip_code', 10)->nullable(); $table->timestamps();
        });
        Schema::create('student_contacts', function (Blueprint $table) {
            $table->id(); $table->foreignId('student_id')->constrained()->cascadeOnDelete(); $table->string('mobile_no', 30)->nullable(); $table->string('email', 150)->nullable(); $table->string('telephone_no', 30)->nullable(); $table->boolean('is_primary')->default(true); $table->timestamps();
        });
        Schema::create('guardians', function (Blueprint $table) {
            $table->id(); $table->foreignId('student_id')->constrained()->cascadeOnDelete(); $table->string('guardian_type', 30); $table->string('full_name', 150); $table->string('relationship', 50)->nullable(); $table->string('contact_no', 30)->nullable(); $table->string('email', 150)->nullable(); $table->string('address', 255)->nullable(); $table->string('occupation', 100)->nullable(); $table->boolean('is_portal_allowed')->default(false); $table->timestamps();
        });
        Schema::create('student_documents', function (Blueprint $table) {
            $table->id(); $table->foreignId('student_id')->constrained()->cascadeOnDelete(); $table->string('document_type', 100); $table->string('file_path'); $table->string('original_name'); $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('applicants', function (Blueprint $table) {
            $table->id(); $table->string('application_no', 30)->unique(); $table->string('first_name', 100); $table->string('middle_name', 100)->nullable(); $table->string('last_name', 100); $table->date('birth_date'); $table->string('sex', 10)->nullable(); $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete(); $table->string('contact_no', 30)->nullable(); $table->string('email', 150)->nullable(); $table->date('application_date')->index(); $table->string('status', 20)->default('Pending')->index(); $table->text('remarks')->nullable(); $table->foreignId('converted_student_id')->nullable()->constrained('students')->nullOnDelete(); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('applicants'); Schema::dropIfExists('student_documents'); Schema::dropIfExists('guardians'); Schema::dropIfExists('student_contacts'); Schema::dropIfExists('student_addresses'); Schema::dropIfExists('students'); }
};
