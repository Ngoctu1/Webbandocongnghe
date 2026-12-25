<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryAdjustment extends Model
{
    protected $fillable = [
        'variant_id', 'sku', 'user_id', 'quantity_before', 'delta', 'quantity_after', 'reason',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
