<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    public const STATUS_POSTED = 'Posted';
    public const STATUS_VOIDED = 'Voided';

    public const DISCOUNT_NONE = 'none';
    public const DISCOUNT_AMOUNT = 'amount';
    public const DISCOUNT_PERCENT = 'percent';

    public const UPDATED_AT = null;

    protected $fillable = [
        'transaction_no',
        'transaction_date',
        'gross_amount',
        'discount_type',
        'discount_value',
        'discount_amount',
        'total_amount',
        'amount_paid',
        'change_amount',
        'cashier_id',
        'status',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'gross_amount' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(SalesItem::class, 'sales_id');
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
