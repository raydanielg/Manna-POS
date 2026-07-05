<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    protected $fillable = [
        'reference', 'business_location_id', 'status',
        'count_date', 'notes', 'created_by',
    ];

    protected $casts = [
        'count_date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(StockCountItem::class);
    }

    public function location()
    {
        return $this->belongsTo(BusinessLocation::class, 'business_location_id');
    }

    public function scopeForCurrentUser($query, $userId = null)
    {
        $uid = $userId ?? auth()->id();
        return $query->where('created_by', $uid);
    }
}
