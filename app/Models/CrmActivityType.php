<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CrmActivityType extends Model {
    protected $fillable = ['created_by','name','key','color','icon','status'];

    public function scopeForCurrentUser($query, $userId = null) {
        $uid = $userId ?? auth()->id();
        return $query->where('created_by', $uid);
    }
}
