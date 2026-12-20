<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Favorite extends Model { protected $fillable=['user_id','series_id']; public function series(){return $this->belongsTo(Series::class);} }