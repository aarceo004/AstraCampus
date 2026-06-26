<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    use HasFactory;

    public const TYPE_BEGINNING = 'BEGINNING';
    public const TYPE_RECEIVING = 'RECEIVING';
    public const TYPE_RECEIVING_CANCEL = 'RECEIVING_CANCEL';
    public const TYPE_SALES = 'SALES';
    public const TYPE_SALES_VOID = 'SALES_VOID';
    public const TYPE_ADJUSTMENT_IN = 'ADJUSTMENT_IN';
    public const TYPE_ADJUSTMENT_OUT = 'ADJUSTMENT_OUT';
    public const TYPE_ADJUSTMENT_CANCEL = 'ADJUSTMENT_CANCEL';

    public const UPDATED_AT = null;

    protected $fillable = [
        'product_id',
        'transaction_type',
        'reference_no',
        'reference_id',
        'quantity_in',
        'quantity_out',
        'unit_cost',
        'transaction_date',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity_in' => 'decimal:3',
            'quantity_out' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'transaction_date' => 'datetime',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
