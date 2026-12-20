<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EpisodeReport extends Model { protected $fillable=['user_id','episode_id','series_id','reason','details','status','admin_notes']; public function user(){return $this->belongsTo(User::class);} public function episode(){return $this->belongsTo(Episode::class);} public function series(){return $this->belongsTo(Series::class);} }