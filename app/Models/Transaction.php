<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Transaction extends Model {
    public $incrementing=false; protected $keyType='string'; protected $fillable=['id','user_id','type','package_id','package_name','coins','amount','currency','gateway','status','provider_ref','provider_order_id','provider_payment_id','payload','admin_note','paid_at'];
    protected $casts=['payload'=>'array','paid_at'=>'datetime'];
    public function user(){return $this->belongsTo(User::class);} 
}