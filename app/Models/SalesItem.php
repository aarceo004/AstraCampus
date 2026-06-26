<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'sales_id',
        'product_id',
        'quantity',
        'selling_price',
        'unit_cost',
        'sales_amount',
        'cost_amount',
        'profit_amount',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'selling_price' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'sales_amount' => 'decimal:2',
            'cost_amount' => 'decimal:2',
            'profit_amount' => 'decimal:2',
        ];
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sales_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
