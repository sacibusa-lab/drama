<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdBooking extends Model
{
    protected $fillable = [
        'user_id', 'name', 'email', 'company', 'package_key', 'package_name', 'placement',
        'amount', 'currency', 'days', 'note', 'status', 'transaction_id', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'days' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }
}
