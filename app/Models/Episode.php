<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Episode extends Model {
    protected $fillable = ['series_id','number','title','video_path','video_url','embed_code','source_type','quality','is_active'];
    protected $casts = ['is_active'=>'boolean'];
    public function series(){ return $this->belongsTo(Series::class); }
}