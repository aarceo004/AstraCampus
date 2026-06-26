<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'Active';
    public const STATUS_INACTIVE = 'Inactive';

    protected $fillable = [
        'product_code',
        'barcode',
        'product_name',
        'category_id',
        'uom',
        'selling_price',
        'current_cost',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'current_cost' => 'decimal:2',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function costs()
    {
        return $this->hasMany(ProductCost::class);
    }

    public function inventoryMovements()
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function receivingDetails()
    {
        return $this->hasMany(ReceivingDetail::class);
    }

    public function adjustmentDetails()
    {
        return $this->hasMany(InventoryAdjustmentDetail::class);
    }

    public function salesItems()
    {
        return $this->hasMany(SalesItem::class);
    }
}
