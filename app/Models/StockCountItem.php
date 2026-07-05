<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCountItem extends Model
{
    protected $fillable = [
        'stock_count_id', 'product_id', 'system_qty',
        'physical_qty', 'variance', 'notes',
    ];

    protected $casts = [
        'system_qty'   => 'decimal:3',
        'physical_qty' => 'decimal:3',
        'variance'     => 'decimal:3',
    ];

    public function stockCount()
    {
        return $this->belongsTo(StockCount::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
