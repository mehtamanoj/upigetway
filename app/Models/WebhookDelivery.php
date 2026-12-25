<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookDelivery extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['delivered_at' => 'datetime', 'next_attempt_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
