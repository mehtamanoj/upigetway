<?php

namespace App\Services;

use App\Models\GatewayConnection;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlanService
{
    public const MAX_QUANTITY = 10;

    public static function ready(): bool
    {
        return Schema::hasTable('plan_purchases');
    }

    /** Merchant accounts owned by admins that can receive plan payments. */
    public function collectors(): Collection
    {
        return GatewayConnection::query()->with('user')
            ->whereHas('user', fn ($query) => $query->where('role', 'Admin')->where(fn ($q) => $q->whereNull('acc_ban')->orWhere('acc_ban', '!=', 'on')))
            ->orderBy('id')->get()
            ->each(fn (GatewayConnection $gateway) => $gateway->applyDefaultLimits());
    }

    public function selectedCollector(): ?int
    {
        $id = DB::table('site_settings')->orderBy('id')->value('plan_gateway_id');

        return $id ? (int) $id : null;
    }

    public function selectCollector(?int $id): void
    {
        $row = DB::table('site_settings')->orderBy('id')->value('id');
        $row
            ? DB::table('site_settings')->where('id', $row)->update(['plan_gateway_id' => $id])
            : DB::table('site_settings')->insert(['brand_name' => 'Upistore', 'plan_gateway_id' => $id]);
    }

    private function collectorFor(string $amount): GatewayConnection
    {
        $enabled = $this->collectors()->where('enabled', true);
        if ($selected = $this->selectedCollector()) {
            $enabled = $enabled->where('id', $selected);
        }
        if ($enabled->isEmpty()) {
            throw ValidationException::withMessages(['plan' => 'Plan payments are not available right now. Please contact support.']);
        }
        $gateway = $enabled->first(fn (GatewayConnection $gateway) => $gateway->coversAmount($amount));
        if (! $gateway) {
            throw ValidationException::withMessages(['plan' => 'This amount cannot be paid in one transaction. Try a lower quantity or contact support.']);
        }

        return $gateway;
    }

    public function purchase(User $buyer, Plan $plan, int $quantity): PlanPurchase
    {
        $amount = Money::decimal($plan->paise() * $quantity);

        $existing = PlanPurchase::query()->with('order.link')
            ->where(['user_id' => $buyer->id, 'plan_id' => $plan->id, 'quantity' => $quantity, 'status' => 'PENDING', 'amount' => $amount])
            ->latest('id')->first();
        if ($existing && $existing->order?->status === 'PENDING' && $existing->order->link && ! $existing->order->link->expired()
            && $existing->days === $plan->days() * $quantity && $existing->qr_requests === $plan->qrLimit() * $quantity) {
            return $existing;
        }

        $gateway = $this->collectorFor($amount);

        return DB::transaction(function () use ($buyer, $plan, $quantity, $amount, $gateway) {
            $order = app(OrderService::class)->create($gateway->user, [
                'order_id' => 'PLAN-'.Str::upper(Str::random(16)),
                'amount' => $amount,
                'customer_mobile' => $buyer->mobile,
                'customer_name' => $buyer->name,
                'remark1' => 'Plan: '.$plan->plan_name.' x'.$quantity,
                'gateway_id' => $gateway->id,
                'expiry_seconds' => 1800,
            ], true);

            return PlanPurchase::create([
                'user_id' => $buyer->id,
                'plan_id' => $plan->id,
                'order_record_id' => $order->id,
                'plan_name' => $plan->plan_name,
                'quantity' => $quantity,
                'amount' => $amount,
                'days' => $plan->days() * $quantity,
                'qr_requests' => $plan->qrLimit() * $quantity,
                'status' => 'PENDING',
                'created_at' => now(),
            ]);
        });
    }

    /** Activate the plan bought with this order once the order is paid. */
    public function activateFor(Order $order): void
    {
        if ($order->status !== 'SUCCESS' || ! str_starts_with((string) $order->order_id, 'PLAN-') || ! self::ready()) {
            return;
        }

        DB::transaction(function () use ($order) {
            $purchase = PlanPurchase::query()->where('order_record_id', $order->id)->lockForUpdate()->first();
            if (! $purchase || $purchase->status === 'SUCCESS') {
                return;
            }
            $user = User::whereKey($purchase->user_id)->lockForUpdate()->first();
            if (! $user) {
                return;
            }

            $running = $user->expiry && $user->expiry->gte(today());
            $start = $running ? $user->expiry->copy() : today();
            $expires = $start->addDays($purchase->days)->toDateString();
            $carry = $running && $user->qr_limit !== null;

            $user->update([
                'expiry' => $expires,
                'plan_id' => $purchase->plan_id,
                'plan_name' => $purchase->plan_name,
                'plan_amount' => $purchase->amount,
                'qr_limit' => ($carry ? (int) $user->qr_limit : 0) + $purchase->qr_requests,
                'qr_used' => $carry ? (int) $user->qr_used : 0,
            ]);
            $purchase->update(['status' => 'SUCCESS', 'expires_on' => $expires, 'activated_at' => now()]);
            Audit::record('plan.activated', $purchase->plan_name.' x'.$purchase->quantity.' active until '.$expires, $user->id);
        });
    }

    public function sync(PlanPurchase $purchase): PlanPurchase
    {
        $order = $purchase->order()->first();
        if ($purchase->status === 'PENDING' && $order) {
            if ($order->status === 'SUCCESS') {
                $this->activateFor($order);
            } elseif ($order->status === 'FAILURE') {
                PlanPurchase::whereKey($purchase->id)->where('status', 'PENDING')->update(['status' => 'FAILURE']);
            }
            $purchase->refresh();
        }

        return $purchase;
    }

    public function syncPending(?int $userId = null): int
    {
        if (! self::ready()) {
            return 0;
        }
        $activated = 0;
        PlanPurchase::query()->where('status', 'PENDING')
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->whereHas('order', fn ($query) => $query->whereIn('status', ['SUCCESS', 'FAILURE']))
            ->orderBy('id')->get()
            ->each(function (PlanPurchase $purchase) use (&$activated) {
                if ($this->sync($purchase)->status === 'SUCCESS') {
                    $activated++;
                }
            });

        return $activated;
    }

    public function approve(PlanPurchase $purchase, string $utr): void
    {
        DB::transaction(function () use ($purchase, $utr) {
            $order = Order::whereKey($purchase->order_record_id)->lockForUpdate()->firstOrFail();
            $purchase = PlanPurchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->status === 'SUCCESS') {
                throw ValidationException::withMessages(['plan' => 'This plan payment is already approved.']);
            }
            if ($order->status === 'FAILURE') {
                $order->update(['status' => 'PENDING']);
            }
            app(OrderService::class)->complete($order, $utr, 'manual');
            $this->activateFor($order->fresh());
        });
    }

    public function reject(PlanPurchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $order = Order::whereKey($purchase->order_record_id)->lockForUpdate()->first();
            $purchase = PlanPurchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->status !== 'PENDING' || $order?->status === 'SUCCESS') {
                throw ValidationException::withMessages(['plan' => 'This plan payment is already processed.']);
            }
            if ($order && $order->status === 'PENDING') {
                $order->update(['status' => 'FAILURE']);
            }
            $purchase->update(['status' => 'FAILURE']);
        });
    }
}
