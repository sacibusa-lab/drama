<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MediaFile extends Model { protected $fillable=['media_folder_id','name','path','disk','mime_type','size']; public function folder(){return $this->belongsTo(MediaFolder::class,'media_folder_id');} }