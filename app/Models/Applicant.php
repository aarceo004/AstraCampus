<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Applicant extends Model
{
    protected $fillable = [
        'application_no',
        'first_name',
        'middle_name',
        'last_name',
        'birth_date',
        'sex',
        'program_id',
        'contact_no',
        'email',
        'application_date',
        'status',
        'remarks',
        'converted_student_id',
        'created_by',
        'previous_school',
        'address_line',
        'guardian_name',
        'guardian_contact_no',
        'photo_path',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'application_date' => 'date',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class);
    }
}
