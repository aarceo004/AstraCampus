<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('previous_school', 150)->nullable()->after('program_id');
            $table->string('address_line', 255)->nullable()->after('email');
            $table->string('guardian_name', 150)->nullable()->after('address_line');
            $table->string('guardian_contact_no', 30)->nullable()->after('guardian_name');
            $table->string('photo_path')->nullable()->after('guardian_contact_no');
        });

        Schema::create('applicant_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->string('requirement_type', 100)->default('Admission Requirement');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('status', 20)->default('Submitted');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_documents');

        Schema::table('applicants', function (Blueprint $table) {
            $table->dropColumn([
                'previous_school',
                'address_line',
                'guardian_name',
                'guardian_contact_no',
                'photo_path',
            ]);
        });
    }
};
