<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ActivityLog extends Model { protected $fillable=['user_id','user_name','event','description','ip_address','user_agent']; public function user(){return $this->belongsTo(User::class);} }