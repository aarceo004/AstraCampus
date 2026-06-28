<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'grade_sheet_id',
        'student_id',
        'enrollment_header_id',
        'grade',
        'remarks',
        'notes',
    ];

    protected $casts = [
        'grade' => 'decimal:2',
    ];

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(GradeSheet::class, 'grade_sheet_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
