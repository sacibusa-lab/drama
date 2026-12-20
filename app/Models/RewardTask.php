<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RewardTask extends Model { protected $fillable=['platform','title','type','reward_coins','target_url','sort_order','is_active']; protected $casts=['is_active'=>'boolean']; }