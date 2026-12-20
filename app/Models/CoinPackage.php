<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CoinPackage extends Model { protected $fillable=['code','name','coins','price_amount','price_currency','bonus_coins','bonus_starts_at','bonus_ends_at','is_active','sort_order']; protected $casts=['is_active'=>'boolean','bonus_starts_at'=>'datetime','bonus_ends_at'=>'datetime']; }