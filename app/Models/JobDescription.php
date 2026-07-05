<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobDescription extends Model
{
    protected $fillable = [
        'title', 'department', 'summary', 'responsibilities',
        'qualifications', 'skills', 'employment_type',
        'min_salary', 'max_salary', 'status', 'created_by',
    ];

    protected $casts = [
        'min_salary' => 'decimal:2',
        'max_salary' => 'decimal:2',
    ];

    public function scopeForCurrentUser($query, $userId = null)
    {
        $uid = $userId ?? auth()->id();
        return $query->where('created_by', $uid);
    }
}
