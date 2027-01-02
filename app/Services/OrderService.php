<?php
namespace App\Services;

use App\Models\GatewayConnection;
use App\Models\Order;
use App\Models\PaymentLink;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /** $planPayment is only for admin-owned orders that collect subscription fees. */
    public function create(User $user, array $data, bool $planPayment = false): Order
    {
        return DB::transaction(function () use ($user, $data, $planPayment) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $planPayment = $planPayment && $user->isAdmin();
            if ($user->acc_ban === 'on' || (! $planPayment && (! $user->expiry || $user->expiry->lt(today())))) throw ValidationException::withMessages(['subscription' => 'Your account needs an active subscription.']);
            $metered = ! $planPayment && $user->qr_limit !== null;
            if ($metered && $user->qr_used >= $user->qr_limit) throw ValidationException::withMessages(['subscription' => 'Your QR Code Request limit is exhausted. Buy a new plan to continue.']);
            if ($user->orders()->where('order_id', $data['order_id'])->exists()) throw ValidationException::withMessages(['order_id' => 'Order ID already exists for this merchant.']);
            $amount = Money::decimal(Money::paise((string) $data['amount']));
            $enabled = $user->gateways()->where('enabled', true)->orderBy('id')->get()
                ->each(fn (GatewayConnection $gateway) => $gateway->applyDefaultLimits());
            $gateways = $enabled
                ->filter(fn (GatewayConnection $gateway) => $gateway->coversAmount($amount))
                ->values();
            if ($enabled->isEmpty()) {
                throw ValidationException::withMessages(['amount' => 'No enabled payment service. Open Connect Merchant, enable a matching service, then try again.']);
            }
            if (! empty($data['gateway_id'])) {
                $gateway = $gateways->firstWhere('id', (int) $data['gateway_id']);
                if (! $gateway) {
                    throw ValidationException::withMessages(['amount' => 'No enabled service covers ₹'.$amount.' for the selected gateway. Check amount limits.']);
                }
            } elseif (isset($data['route'])) {
                $pool = $gateways->where('provider', strtolower((string) $data['route']))->values();
                $gateway = $this->nextGatewayInRotation($user, $pool);
                if (! $gateway) {
                    throw ValidationException::withMessages(['amount' => 'No enabled '.strtoupper((string) $data['route']).' service covers ₹'.$amount.'.']);
                }
            } else {
                // All covering services share the load: 1st order → 1st, 2nd → 2nd, then wrap.
                $gateway = $this->nextGatewayInRotation($user, $gateways);
            }
            if (! $gateway) {
                throw ValidationException::withMessages(['amount' => 'No enabled payment service covers ₹'.$amount.'. Set amount limits and enable a matching service.']);
            }
            // UPI tn/tr comment: datetime-based unique id (also stored as Paytm match reference).
            $ref = $this->uniqueTxnComment();
            $payable = $this->uniquePayableAmount($gateway, $amount);
            $order = $user->orders()->create([
                'order_id' => $data['order_id'], 'user_token' => $user->user_token, 'amount' => $amount,
                'payable_amount' => $payable,
                'customer_mobile' => $data['customer_mobile'], 'customer_name' => $data['customer_name'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'redirect_url' => $data['redirect_url'] ?? '', 'remark1' => $data['remark1'] ?? '', 'remark2' => $data['remark2'] ?? '',
                'udf1' => $data['udf1'] ?? '', 'udf2' => $data['udf2'] ?? '', 'udf3' => $data['udf3'] ?? '',
                'status' => 'PENDING', 'method' => strtoupper($gateway->provider), 'gateway_id' => $gateway->id,
                'gateway_txn' => $ref, 'byteTransactionId' => $ref, 'paytm_txn_ref' => $ref,
                'HDFC_TXNID' => '2560'.random_int(1000000, 9999999).time(), 'description' => $ref,
                'create_date' => now(), 'payee_vpa' => $this->payeeVpa($gateway),
                'utr' => '', 'plan_id' => '',
            ]);
            PaymentLink::create(['order_record_id' => $order->id, 'order_id' => $order->order_id, 'link_token' => Str::random(64), 'payee_vpa' => $order->payee_vpa, 'created_at' => now(), 'expiry_seconds' => $data['expiry_seconds'] ?? 7200]);
            if ($metered) $user->increment('qr_used');
            return $order->load('link');
        });
    }

    public function complete(Order $order, string $utr, string $source, array $details = []): Order
    {
        $completedNow = false;
        $order = DB::transaction(function () use ($order, $utr, $source, $details, &$completedNow) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'SUCCESS') {
                return $order;
            }
            if ($order->status !== 'PENDING') {
                throw ValidationException::withMessages(['payment' => 'This order is already closed.']);
            }
            if ($utr === '' || strlen($utr) > 64) {
                throw ValidationException::withMessages(['payment' => 'The service returned no valid payment reference.']);
            }
            if (DB::table('payment_receipts')->where('utr', $utr)->exists() || Order::where('utr', $utr)->where('id', '!=', $order->id)->exists()) {
                throw ValidationException::withMessages(['utr' => 'This payment reference has already been used.']);
            }
            DB::table('payment_receipts')->insert(['order_id' => $order->id, 'utr' => $utr, 'source' => $source, 'created_at' => now()]);
            $order->update(['status' => 'SUCCESS', 'utr' => $utr]);
            $info = is_array($details['additionalInfo'] ?? null) ? $details['additionalInfo'] : null;
            $payerVpa = trim((string) ($details['vpa'] ?? ''));
            if ($payerVpa === '' && is_array($info)) {
                $payerVpa = trim((string) ($info['virtualPaymentAddr'] ?? $info['payerVpa'] ?? $info['vpa'] ?? ''));
            }
            $customerName = trim((string) ($details['name'] ?? ''));
            if ($customerName === '' && is_array($info)) {
                $customerName = trim((string) ($info['customerName'] ?? $info['payerName'] ?? ''));
            }
            $report = [
                'order_id' => $order->order_id,
                'user_id' => $order->user_id,
                'user_token' => $order->user_token,
                'amount' => $order->amount,
                'UTR' => $utr,
                'transactionId' => $details['transactionId'] ?? $utr,
                'status' => 'SUCCESS',
                'paymentApp' => $details['collectionMode'] ?? $source,
                'vpa' => $payerVpa !== '' ? $payerVpa : null,
                'user_name' => $customerName !== '' ? $customerName : null,
                'merchantTransactionId' => $info['comment'] ?? ($order->paytm_txn_ref ?: $order->byteTransactionId),
                'transactionNote' => $info['comment'] ?? null,
                'date' => now(),
            ];
            if (Schema::hasColumn('reports', 'additional_info')) {
                $report['additional_info'] = $info ? json_encode($info, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
            }
            DB::table('reports')->insert($report);
            DB::table('webhook_deliveries')->insertOrIgnore(['order_id' => $order->id, 'created_at' => now(), 'updated_at' => now()]);
            if ($order->gateway_id) {
                $gateway = GatewayConnection::query()->whereKey($order->gateway_id)->lockForUpdate()->first();
                if ($gateway && $gateway->recordSuccessfulPayment($order->amount)) {
                    Audit::record('service.usage_exhausted', $gateway->provider.' #'.$gateway->id.' auto-disabled at ₹'.$gateway->usage_limit, $order->user_id);
                }
            }
            Audit::record('order.completed', 'Order #'.$order->id.' confirmed by '.$source, $order->user_id);
            app(PlanService::class)->activateFor($order);
            $completedNow = true;

            return $order;
        });

        // Fire merchant callback as soon as SUCCESS is committed (cron remains a retry fallback).
        if ($completedNow) {
            $this->dispatchWebhook($order);
        }

        return $order;
    }

    private function dispatchWebhook(Order $order): void
    {
        try {
            app(MerchantSchedule::class)->sendOrderWebhook($order->fresh() ?? $order);
        } catch (\Throwable) {
            // Retried by cron:run minute / sendWebhooks.
        }
    }

    public function fail(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'PENDING') return $order;
            $order->update(['status' => 'FAILURE']);
            DB::table('webhook_deliveries')->insertOrIgnore(['order_id' => $order->id, 'created_at' => now(), 'updated_at' => now()]);

            return $order;
        });
    }

    /**
     * Alternate among gateways that cover this amount (stable order by id).
     * Uses the merchant's last order that hit any of these gateways.
     */
    private function nextGatewayInRotation(User $user, $gateways): ?GatewayConnection
    {
        $gateways = collect($gateways)->values();
        if ($gateways->isEmpty()) {
            return null;
        }
        if ($gateways->count() === 1) {
            return $gateways->first();
        }
        $ids = $gateways->pluck('id')->map(fn ($id) => (int) $id)->all();
        $lastId = (int) (Order::query()
            ->where('user_id', $user->id)
            ->whereIn('gateway_id', $ids)
            ->orderByDesc('id')
            ->value('gateway_id') ?: 0);
        if ($lastId === 0) {
            return $gateways->first();
        }
        $index = $gateways->search(fn (GatewayConnection $gateway) => (int) $gateway->id === $lastId);
        if ($index === false) {
            return $gateways->first();
        }

        return $gateways->get(($index + 1) % $gateways->count());
    }

    /**
     * Keep the requested amount on the order. For BharatPe and Google Pay, give each pending
     * order a unique QR amount so same-value payments cannot confirm the wrong order.
     */
    private function uniquePayableAmount(GatewayConnection $gateway, string $amount): string
    {
        if (! in_array($gateway->provider, ['bharatpe', 'googlepay'], true) || ! Schema::hasColumn('orders', 'payable_amount')) {
            return $amount;
        }

        $minPaise = 1;
        try {
            if ($gateway->min_amount !== null && $gateway->min_amount !== '') {
                $minPaise = max(1, Money::paiseLoose($gateway->min_amount));
            }
        } catch (\InvalidArgumentException) {
            $minPaise = 1;
        }

        $used = [];
        $pending = Order::query()
            ->where('gateway_id', $gateway->id)
            ->where('status', 'PENDING')
            ->lockForUpdate()
            ->get(['amount', 'payable_amount']);
        foreach ($pending as $order) {
            try {
                $used[Money::paiseLoose($order->payableAmount())] = true;
            } catch (\InvalidArgumentException) {
                continue;
            }
        }

        $paise = Money::paise($amount);
        while ($paise >= $minPaise && isset($used[$paise])) {
            $paise--;
        }
        if ($paise < $minPaise) {
            throw ValidationException::withMessages([
                'amount' => 'Too many pending payments of ₹'.$amount.' on this service. Wait for one to finish, then try again.',
            ]);
        }

        return Money::decimal($paise);
    }

    private function payeeVpa(GatewayConnection $gateway): string
    {
        $vpa = trim((string) $gateway->upi_id);
        if ($gateway->provider === 'bharatpe') {
            $normalized = app(\App\Services\Payments\BharatPeService::class)->normalizeUpi($vpa);

            return $normalized !== '' ? $normalized : $vpa;
        }

        return $vpa;
    }

    /** e.g. 20261103180845123456AB — unique UPI/Paytm transaction comment. */
    private function uniqueTxnComment(): string
    {
        $stamp = now()->format('YmdHis');
        $micro = substr(str_pad((string) ((int) ((microtime(true) - floor(microtime(true))) * 1000000)), 6, '0', STR_PAD_LEFT), 0, 6);
        $ref = $stamp.$micro.strtoupper(Str::random(2));

        for ($i = 0; $i < 5; $i++) {
            $exists = Order::query()->where(function ($query) use ($ref) {
                $query->where('paytm_txn_ref', $ref)
                    ->orWhere('byteTransactionId', $ref)
                    ->orWhere('description', $ref);
            })->exists();
            if (! $exists) {
                return $ref;
            }
            $ref = $stamp.$micro.strtoupper(Str::random(4));
        }

        return $stamp.$micro.strtoupper(Str::random(6));
    }
}
