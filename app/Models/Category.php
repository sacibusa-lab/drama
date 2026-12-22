<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Category extends Model {
    use SoftDeletes;
    protected $fillable = ['name','slug','icon','image','description','sort_order','is_active','parent_id'];
    protected $casts = ['is_active'=>'boolean'];
    public function seriesList(){ return $this->belongsToMany(Series::class,'category_series','category_id','series_id'); }
    public function parent(){ return $this->belongsTo(Category::class, 'parent_id'); }
    public function children(){ return $this->hasMany(Category::class, 'parent_id'); }
}
