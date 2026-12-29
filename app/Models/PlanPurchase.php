<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanPurchase extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = [
        'amount' => 'decimal:2',
        'expires_on' => 'date',
        'created_at' => 'datetime',
        'activated_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function order() { return $this->belongsTo(Order::class, 'order_record_id'); }
}
