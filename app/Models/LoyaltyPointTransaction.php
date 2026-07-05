<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyPointTransaction extends Model
{
    protected $fillable = [
        'customer_id', 'type', 'points', 'balance_after',
        'reason', 'sale_id', 'created_by',
    ];

    protected $casts = [
        'points'       => 'decimal:2',
        'balance_after'=> 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function scopeForCurrentUser($query, $userId = null)
    {
        $uid = $userId ?? auth()->id();
        return $query->where('created_by', $uid);
    }
}
