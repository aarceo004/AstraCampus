<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradingPeriod extends Model
{
    protected $fillable = [
        'term_id',
        'period_code',
        'period_name',
        'weight_percent',
        'status',
    ];

    protected $casts = [
        'weight_percent' => 'decimal:2',
    ];

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
