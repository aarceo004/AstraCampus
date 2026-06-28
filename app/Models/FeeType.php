<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    protected $fillable = [
        'fee_code',
        'fee_name',
        'fee_category',
        'status',
    ];
}
