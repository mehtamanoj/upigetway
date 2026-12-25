<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentLink extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['created_at' => 'datetime', 'expiry_seconds' => 'integer'];
    public function order() { return $this->belongsTo(Order::class, 'order_record_id'); }
    public function expired(): bool { return ! $this->created_at || $this->created_at->copy()->addSeconds($this->expiry_seconds)->isPast(); }
}
