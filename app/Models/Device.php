<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Device extends Model { protected $table='user_devices'; protected $fillable=['user_id','platform','device','name','app_version','is_physical','last_seen_at']; protected $casts=['is_physical'=>'boolean','last_seen_at'=>'datetime']; }