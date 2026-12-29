<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    public const FEATURES = [
        'zero_txn_fee' => '0 Transaction Fee *',
        'realtime_txn' => 'Realtime Transaction',
        'no_amount_limit' => 'No Amount Limit',
        'dynamic_qr' => 'Dynamic QR Code',
        'api_access' => 'API & Webhook Access',
        'accept_all_upi' => 'Multiple Merchants',
        'support_247' => 'Customer Support',
        'custom_checkout' => 'Custom Checkout',
    ];

    public const ICONS = ['award', 'star', 'briefcase', 'archive'];

    protected $table = 'subscription_plan';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['amount' => 'decimal:2', 'recommended' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function days(): int
    {
        return max(1, (int) $this->expiry);
    }

    public function qrLimit(): int
    {
        return max(0, (int) $this->qr_requests);
    }

    public function paise(): int
    {
        return Money::paiseLoose($this->amount);
    }

    public function group(): string
    {
        $days = $this->days();

        return match (true) {
            $days <= 31 => 'Monthly Plan',
            $days <= 100 => 'Quarterly Plan',
            $days <= 190 => 'Half Yearly Plan',
            default => 'Yearly Plan',
        };
    }

    public static function money(string|int|float|null $amount, bool $grouped = true): string
    {
        $paise = Money::paiseLoose($amount);
        $decimals = $paise % 100 === 0 ? 0 : 2;

        return number_format($paise / 100, $decimals, '.', $grouped ? ',' : '');
    }
}
