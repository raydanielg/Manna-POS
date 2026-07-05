<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeKpi extends Model
{
    protected $table = 'employee_kpis';

    protected $fillable = [
        'user_id', 'business_location_id', 'metric_name',
        'target_value', 'actual_value', 'period_type',
        'period_start', 'period_end', 'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'target_value' => 'decimal:2',
        'actual_value' => 'decimal:2',
        'period_start' => 'date',
        'period_end'   => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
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
