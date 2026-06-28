<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = [
        'profile',
        'filename',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'status',
        'summary',
        'created_by',
    ];

    protected $casts = [
        'summary' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
