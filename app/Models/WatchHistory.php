<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WatchHistory extends Model {
    protected $fillable=['user_id','series_id','episode_id','progress_ms','duration_ms','watched_at'];
    protected $casts=['watched_at'=>'datetime'];
    public function series(){return $this->belongsTo(Series::class);} public function episode(){return $this->belongsTo(Episode::class);}
}