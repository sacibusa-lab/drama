<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EpisodeUnlock extends Model { protected $fillable=['user_id','episode_id','method','coins_spent']; public function episode(){return $this->belongsTo(Episode::class);} public function user(){return $this->belongsTo(User::class);} }