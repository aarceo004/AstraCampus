<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReceivingDetail extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'receiving_id',
        'product_id',
        'quantity',
        'unit_cost',
        'total_cost',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function receiving()
    {
        return $this->belongsTo(ReceivingHeader::class, 'receiving_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
