<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Role extends Model {
    protected $fillable = ['name','slug','permissions','is_system'];
    protected $casts = ['permissions'=>'array','is_system'=>'boolean'];
    public function users(){ return $this->hasMany(User::class); }
}