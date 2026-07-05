<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{
    protected $fillable = [
        'customer_id', 'sale_id', 'amount', 'payment_date',
        'payment_method', 'reference', 'notes', 'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount'       => 'decimal:2',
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
