<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PushNotification extends Model { protected $fillable=['title','body','image_url','action_url','audience','user_id','status','sent_at']; protected $casts=['sent_at'=>'datetime']; public function user(){return $this->belongsTo(User::class);} }