<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StaticPage extends Model { protected $fillable=['title','slug','content','show_in_footer','is_active']; protected $casts=['show_in_footer'=>'boolean','is_active'=>'boolean']; }