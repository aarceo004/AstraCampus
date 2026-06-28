<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnrollmentSubject extends Model
{
    protected $fillable = [
        'enrollment_header_id',
        'subject_id',
        'units',
        'status',
    ];

    protected $casts = [
        'units' => 'decimal:2',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(EnrollmentHeader::class, 'enrollment_header_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
