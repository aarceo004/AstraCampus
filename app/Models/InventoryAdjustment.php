<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryAdjustment extends Model
{
    use HasFactory;

    public const TYPE_IN = 'Adjustment In';
    public const TYPE_OUT = 'Adjustment Out';

    public const STATUS_DRAFT = 'Draft';
    public const STATUS_POSTED = 'Posted';
    public const STATUS_CANCELLED = 'Cancelled';

    public const UPDATED_AT = null;

    protected $fillable = [
        'adjustment_no',
        'adjustment_date',
        'adjustment_type',
        'remarks',
        'status',
        'created_by',
        'posted_by',
        'posted_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'adjustment_date' => 'date',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function details()
    {
        return $this->hasMany(InventoryAdjustmentDetail::class, 'adjustment_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function postedBy()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
