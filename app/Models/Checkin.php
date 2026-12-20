<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Checkin extends Model { protected $fillable=['user_id','checked_on','day','coins']; protected $casts=['checked_on'=>'date']; }