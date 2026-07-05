<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Brand extends Model {
    protected $fillable = ['created_by','name','description','status','parent_id'];
    public function products() { return $this->hasMany(Product::class); }
    public function parent() { return $this->belongsTo(Brand::class, 'parent_id'); }
    public function children() { return $this->hasMany(Brand::class, 'parent_id'); }
    public function scopeForCurrentUser($query, $userId = null) {
        $uid = $userId ?? auth()->id();
        return $query->where('created_by', $uid);
    }
}
