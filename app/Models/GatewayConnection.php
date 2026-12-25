<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class GatewayConnection extends Model
{
    public const DEFAULT_MIN_AMOUNT = '50.00';
    public const DEFAULT_MAX_AMOUNT = '50000.00';
    public const DEFAULT_DAILY_LIMIT = '100000.00';
    public const DEFAULT_MONTHLY_LIMIT = '5000000.00';
    public const DEFAULT_USAGE_LIMIT = '10000000.00';

    protected $guarded = ['id'];
    protected $hidden = ['credentials'];
    protected $casts = [
        'credentials' => 'encrypted:array',
        'enabled' => 'boolean',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'usage_limit' => 'decimal:2',
        'usage_total' => 'decimal:2',
        'daily_limit' => 'decimal:2',
        'monthly_limit' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function fingerprint(string $provider, array $credentials, ?string $phone, ?string $upi): string
    {
        $phone = preg_replace('/\D/', '', (string) $phone);
        $identity = match ($provider) {
            'paytm' => 'mid:'.strtoupper(trim((string) ($credentials['MID'] ?? ''))),
            'bharatpe' => 'merchant:'.trim((string) ($credentials['merchantId'] ?? '')),
            'googlepay' => trim((string) ($credentials['merchantId'] ?? '')) !== ''
                ? 'merchant:'.trim((string) $credentials['merchantId'])
                : 'upi:'.strtolower(trim((string) $upi)),
            'sbi' => 'user:'.strtolower(trim((string) ($credentials['username'] ?? ''))),
            'mobikwik' => 'auth:'.hash('sha256', trim((string) ($credentials['Authorization'] ?? ''))),
            'phonepe' => 'phone:'.$phone.':'.trim((string) ($credentials['groupValue'] ?? '')),
            'hdfc', 'freecharge' => 'phone:'.$phone,
            default => 'upi:'.strtolower(trim((string) $upi)),
        };

        return hash('sha256', $provider.'|'.$identity);
    }

    public function label(): string
    {
        $credentials = $this->credentials ?? [];
        $detail = match ($this->provider) {
            'paytm' => $credentials['MID'] ?? null,
            'bharatpe', 'googlepay' => $credentials['merchantId'] ?? null,
            'sbi' => $credentials['username'] ?? null,
            'phonepe' => $credentials['groupValue'] ?? $this->phone,
            default => $this->phone,
        };

        $limit = ($this->min_amount !== null && $this->max_amount !== null)
            ? ('₹'.$this->min_amount.'–₹'.$this->max_amount)
            : null;

        return collect([
            config('payments.providers.'.$this->provider, $this->provider),
            $this->display_name,
            $detail,
            $this->upi_id,
            $limit,
        ])->filter()->implode(' · ');
    }

    public function applyDefaultLimits(): self
    {
        $changed = false;
        if ($this->min_amount === null || (float) $this->min_amount <= 0) {
            $this->min_amount = self::DEFAULT_MIN_AMOUNT;
            $changed = true;
        }
        if ($this->max_amount === null || (float) $this->max_amount <= 0) {
            $this->max_amount = self::DEFAULT_MAX_AMOUNT;
            $changed = true;
        }
        if ($this->daily_limit === null || (float) $this->daily_limit <= 0) {
            $this->daily_limit = self::DEFAULT_DAILY_LIMIT;
            $changed = true;
        }
        if ($this->monthly_limit === null || (float) $this->monthly_limit <= 0) {
            $this->monthly_limit = self::DEFAULT_MONTHLY_LIMIT;
            $changed = true;
        }
        if ($this->usage_limit === null || (float) $this->usage_limit <= 0) {
            $this->usage_limit = self::DEFAULT_USAGE_LIMIT;
            $changed = true;
        }
        if ($this->usage_total === null) {
            $this->usage_total = '0.00';
            $changed = true;
        }
        if ($changed && $this->exists) {
            $this->save();
        }

        return $this;
    }

    public function hasAmountLimit(): bool
    {
        return $this->min_amount !== null && $this->max_amount !== null
            && (float) $this->min_amount > 0
            && (float) $this->max_amount >= (float) $this->min_amount;
    }

    public function hasUsageLimit(): bool
    {
        return $this->usage_limit !== null && (float) $this->usage_limit > 0;
    }

    public function hasDailyLimit(): bool
    {
        return $this->daily_limit !== null && (float) $this->daily_limit > 0;
    }

    public function hasMonthlyLimit(): bool
    {
        return $this->monthly_limit !== null && (float) $this->monthly_limit > 0;
    }

    public function periodCollectedAmount(string $period): string
    {
        $query = Order::query()
            ->where('gateway_id', $this->id)
            ->where('status', 'SUCCESS');

        if ($period === 'day') {
            $query->whereDate('create_date', today());
        } elseif ($period === 'month') {
            $query->whereBetween('create_date', [now()->startOfMonth()->toDateTimeString(), now()->endOfMonth()->toDateTimeString()]);
        }

        try {
            return Money::normalize($query->sum('amount') ?: 0);
        } catch (\InvalidArgumentException) {
            return '0.00';
        }
    }

    public function periodRemainingPaise(string $period): ?int
    {
        $limit = $period === 'day' ? $this->daily_limit : ($period === 'month' ? $this->monthly_limit : null);
        if ($limit === null || (float) $limit <= 0) {
            return null;
        }
        try {
            $cap = Money::paiseLoose($limit);
            $used = Money::paiseLoose($this->periodCollectedAmount($period));
        } catch (\InvalidArgumentException) {
            return 0;
        }

        return max(0, $cap - $used);
    }

    public function periodRemainingAmount(string $period): string
    {
        $remaining = $this->periodRemainingPaise($period);
        if ($remaining === null) {
            return '—';
        }

        return Money::decimal($remaining);
    }

    public function amountLimitLabel(): string
    {
        if (! $this->hasAmountLimit()) {
            return 'Limit not set';
        }

        return '₹'.$this->min_amount.'–₹'.$this->max_amount;
    }

    public function usageLabel(): string
    {
        if (! $this->hasUsageLimit()) {
            return 'Max collect not set';
        }

        return 'Total ₹'.$this->usage_limit.' · Left ₹'.$this->usageRemainingAmount();
    }

    public function usageRemainingPaise(): ?int
    {
        if (! $this->hasUsageLimit()) {
            return null;
        }
        try {
            $limit = Money::paiseLoose($this->usage_limit);
            $used = Money::paiseLoose($this->usage_total ?: 0);
        } catch (\InvalidArgumentException) {
            return 0;
        }

        return max(0, $limit - $used);
    }

    public function usageRemainingAmount(): string
    {
        $remaining = $this->usageRemainingPaise();
        if ($remaining === null) {
            return '—';
        }

        return Money::decimal($remaining);
    }

    public function usageUsedAmount(): string
    {
        try {
            return Money::normalize($this->usage_total ?: 0);
        } catch (\InvalidArgumentException) {
            return '0.00';
        }
    }

    public function isUsageExhausted(): bool
    {
        $remaining = $this->usageRemainingPaise();

        return $remaining !== null && $remaining <= 0;
    }

    /** True when this order amount fits the per-txn range and remaining collect caps. */
    public function coversAmount(string|float|int $amount): bool
    {
        if (! $this->hasAmountLimit() || ! $this->hasUsageLimit()) {
            return false;
        }
        try {
            $paise = Money::paiseLoose($amount);
            $min = Money::paiseLoose($this->min_amount);
            $max = Money::paiseLoose($this->max_amount);
        } catch (\InvalidArgumentException) {
            return false;
        }
        if ($paise < $min || $paise > $max) {
            return false;
        }
        $remaining = $this->usageRemainingPaise();
        if ($remaining === null || $paise > $remaining) {
            return false;
        }
        if ($this->hasDailyLimit()) {
            $dailyLeft = $this->periodRemainingPaise('day');
            if ($dailyLeft === null || $paise > $dailyLeft) {
                return false;
            }
        }
        if ($this->hasMonthlyLimit()) {
            $monthlyLeft = $this->periodRemainingPaise('month');
            if ($monthlyLeft === null || $paise > $monthlyLeft) {
                return false;
            }
        }

        return true;
    }

    /**
     * Add a successful payment toward the collect cap; auto-disable when exhausted.
     * Returns true when the service was turned off by this payment.
     */
    public function recordSuccessfulPayment(string|float|int $amount): bool
    {
        if (! $this->hasUsageLimit()) {
            return false;
        }
        $gateway = static::query()->whereKey($this->id)->lockForUpdate()->first();
        if (! $gateway) {
            return false;
        }
        try {
            $added = Money::paiseLoose($amount);
            $used = Money::paiseLoose($gateway->usage_total ?: 0);
            $limit = Money::paiseLoose($gateway->usage_limit);
        } catch (\InvalidArgumentException) {
            return false;
        }
        $newTotal = Money::decimal($used + $added);
        $exhausted = ($used + $added) >= $limit;
        $gateway->usage_total = $newTotal;
        if ($exhausted) {
            $gateway->enabled = false;
        }
        $gateway->save();
        $this->usage_total = $gateway->usage_total;
        $this->enabled = $gateway->enabled;

        return $exhausted;
    }

    public function overlapsAmountRange(self $other): bool
    {
        if (! $this->hasAmountLimit() || ! $other->hasAmountLimit()) {
            return false;
        }
        try {
            $aMin = Money::paiseLoose($this->min_amount);
            $aMax = Money::paiseLoose($this->max_amount);
            $bMin = Money::paiseLoose($other->min_amount);
            $bMax = Money::paiseLoose($other->max_amount);
        } catch (\InvalidArgumentException) {
            return false;
        }

        return $aMin <= $bMax && $bMin <= $aMax;
    }
}
