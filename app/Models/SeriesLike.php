<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeriesLike extends Model { protected $table='series_likes'; protected $fillable=['user_id','series_id']; }