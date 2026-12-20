<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model {
    protected $fillable = ['name','slug','icon','description','sort_order','is_active'];
    protected $casts = ['is_active'=>'boolean'];
    public function seriesList(){ return $this->belongsToMany(Series::class,'category_series','category_id','series_id'); }
}