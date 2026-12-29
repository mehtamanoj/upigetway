<?php

namespace App\Services;

use App\Models\GatewayConnection;
use App\Models\Order;
use App\Models\PaymentLink;
use App\Services\Payments\BharatPeService;
use App\Services\Payments\HdfcService;
use App\Services\Payments\MerchantServices;
use App\Services\Payments\PhonePeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MerchantSchedule
{
    public function __construct(
        private PaymentVerifier $verifier,
        private HdfcService $hdfc,
        private PhonePeService $phonepe,
        private MerchantServices $services,
        private BharatPeService $bharatpe,
    ) {}

    public function bharatpeSessions(): array
    {
        $refreshed = 0;
        $failed = 0;
        GatewayConnection::query()->where('provider', 'bharatpe')->orderBy('id')->each(function (GatewayConnection $gateway) use (&$refreshed, &$failed) {
            $credentials = $gateway->credentials ?? [];
            if (trim((string) ($credentials['refresh_token'] ?? '')) === '') {
                return;
            }
            try {
                $fresh = $this->bharatpe->refresh($credentials);
                if (($fresh['token'] ?? '') !== '' && ($fresh['token'] ?? '') !== ($credentials['token'] ?? '')) {
                    $gateway->update(['credentials' => $fresh]);
                    $refreshed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('BharatPe session refresh failed', ['gateway_id' => $gateway->id, 'error' => $e->getMessage()]);
            }
        });

        return compact('refreshed', 'failed');
    }

    public function hdfcSessions(): array
    {
        $refreshed = 0;
        $failed = 0;
        GatewayConnection::query()->where('provider', 'hdfc')->where('enabled', true)->orderBy('id')->each(function (GatewayConnection $gateway) use (&$refreshed, &$failed) {
            $credentials = $gateway->credentials ?? [];
            $session = $this->hdfcSession($credentials['phone'] ?? $gateway->phone, $credentials['device'] ?? '', $credentials['pin'] ?? '');
            if (! $session) {
                $failed++;
                return;
            }
            $credentials['session'] = $session;
            $gateway->update(['credentials' => $credentials]);
            $refreshed++;
        });
        if (Schema::hasTable('hdfc')) {
            foreach (DB::table('hdfc')->where('status', 'Active')->get() as $row) {
                $session = $this->hdfcSession($row->number, $row->device_id, $row->pin);
                if (! $session) {
                    $failed++;
                    continue;
                }
                DB::table('hdfc')->where('id', $row->id)->update(['seassion' => $session]);
                $refreshed++;
            }
        }

        return compact('refreshed', 'failed');
    }

    public function daily(): array
    {
        $failedIds = Order::query()->where('status', 'PENDING')->whereNotNull('create_date')->where('create_date', '<=', now()->subHour())->pluck('id');
        $failedOrders = Order::query()->whereIn('id', $failedIds)->update(['status' => 'FAILURE']);
        if (Schema::hasTable('webhook_deliveries')) {
            foreach ($failedIds as $id) {
                DB::table('webhook_deliveries')->updateOrInsert(['order_id' => $id], ['delivered_at' => null, 'attempts' => 0, 'last_error' => null, 'next_attempt_at' => null, 'updated_at' => now(), 'created_at' => now()]);
            }
        }
        $vipOff = 0;
        $expiryNotices = 0;
        if (Schema::hasColumn('users', 'route_2') && Schema::hasColumn('users', 'vip_expiry')) {
            $query = DB::table('users')->where('route_2', 'on')->whereDate('vip_expiry', '<=', today());
            if (Schema::hasColumn('users', 'telegram_subscribed')) {
                $query->where('telegram_subscribed', 'on');
            }
            foreach ($query->get() as $user) {
                DB::table('users')->where('id', $user->id)->update(['route_2' => 'off']);
                $vipOff++;
                if ($this->telegram($user->telegram_chat_id ?? null, 'Your VIP subscription has expired. Renew it to keep route 2 active.')) {
                    $expiryNotices++;
                }
            }
        }

        return compact('failedOrders', 'vipOff', 'expiryNotices');
    }

    public function minute(): array
    {
        return $this->verifyPending() + $this->sendWebhooks() + $this->cleanupLinks() + $this->applyPlans() + $this->notifyPayments() + $this->bharatpeSessions();
    }

    public function upiIds(): array
    {
        $bharatpe = 0;
        $phonepe = 0;
        $hdfc = 0;
        if (Schema::hasTable('bharatpe_tokens')) {
            $rows = DB::table('bharatpe_tokens')->where(function ($query) {
                $query->whereNull('Upiid')->orWhere('Upiid', '');
            })->whereNotNull('token')->whereNotNull('cookie')->whereNotNull('merchantId')->get();
            foreach ($rows as $row) {
                $vpa = $this->bharatpeVpa(['merchantId' => $row->merchantId, 'token' => $row->token, 'cookie' => $row->cookie]);
                if (! $vpa) continue;
                DB::table('bharatpe_tokens')->where('id', $row->id)->update(['Upiid' => $vpa]);
                $bharatpe++;
            }
        }
        GatewayConnection::query()->where('provider', 'bharatpe')->where(function ($query) {
            $query->whereNull('upi_id')->orWhere('upi_id', '');
        })->orderBy('id')->each(function (GatewayConnection $gateway) use (&$bharatpe) {
            $vpa = $this->bharatpeVpa($gateway->credentials ?? []);
            if ($vpa) {
                $gateway->update(['upi_id' => $vpa]);
                $bharatpe++;
            }
        });
        if (Schema::hasColumn('users', 'upi_id') && Schema::hasColumn('users', 'phonepe_connected')) {
            foreach (DB::table('users')->where('phonepe_connected', 'Yes')->where(function ($query) {
                $query->whereNull('upi_id')->orWhere('upi_id', '');
            })->get() as $user) {
                $gateway = GatewayConnection::query()->where('user_id', $user->id)->where('provider', 'phonepe')->where('enabled', true)->first();
                $vpa = $gateway ? $this->phonepeVpa($gateway) : null;
                if (! $vpa) continue;
                DB::table('users')->where('id', $user->id)->update(['upi_id' => $vpa]);
                $phonepe++;
            }
        }
        if (Schema::hasTable('hdfc')) {
            foreach (DB::table('hdfc')->where('status', 'Active')->where(function ($query) {
                $query->whereNull('UPI')->orWhere('UPI', '');
            })->get() as $row) {
                $vpa = $this->hdfcVpa($row->seassion ?? '');
                if (! $vpa) continue;
                DB::table('hdfc')->where('id', $row->id)->update(['UPI' => $vpa]);
                $hdfc++;
            }
        }

        return compact('bharatpe', 'phonepe', 'hdfc');
    }

    public function payouts(): array
    {
        if (! Schema::hasTable('withdrawals')) return ['sent' => 0, 'skipped' => 'withdrawals table is not present'];
        $merchant = config('payments.payout_mch_id');
        $key = config('payments.payout_key');
        if (! $merchant || ! $key) return ['sent' => 0, 'skipped' => 'PAYOUT_MCH_ID and PAYOUT_KEY are not set'];
        $sent = 0;
        $failed = 0;
        foreach (DB::table('withdrawals')->where('status', 'pending')->get() as $row) {
            $name = $row->receive_name ?? $row->account_name ?? null;
            if (! $name || empty($row->bank_account_number) || empty($row->ifsc_code)) {
                $failed++;
                continue;
            }
            $params = [
                'mch_id' => $merchant,
                'mch_transferId' => $row->withdraw_id,
                'transfer_amount' => $row->amount,
                'apply_date' => now()->format('Y-m-d H:i:s'),
                'bank_code' => 'IDPT0001',
                'receive_name' => $name,
                'receive_account' => $row->bank_account_number,
                'remark' => $row->ifsc_code,
                'back_url' => url('/bytevip/payoutcallback'),
                'sign_type' => 'MD5',
            ];
            ksort($params);
            $sign = md5(implode('&', array_map(fn ($k, $v) => $k.'='.$v, array_keys($params), $params)).'&key='.$key);
            try {
                $response = Http::asForm()->timeout(20)->post(config('payments.payout_url'), $params + ['sign' => $sign])->json();
            } catch (\Throwable $e) {
                Log::warning('Payout request failed', ['withdraw_id' => $row->withdraw_id, 'error' => $e->getMessage()]);
                $failed++;
                continue;
            }
            if (($response['respCode'] ?? '') !== 'SUCCESS' || empty($response['tradeNo'])) {
                $failed++;
                continue;
            }
            DB::table('withdrawals')->where('withdraw_id', $row->withdraw_id)->update(['status' => 'processing']);
            $sent++;
            $chat = Schema::hasColumn('users', 'telegram_chat_id') ? DB::table('users')->where('id', $row->user_id)->value('telegram_chat_id') : null;
            $this->telegram($chat, 'Payout request '.$row->withdraw_id.' for '.$row->amount.' is being processed.');
        }

        return compact('sent', 'failed');
    }

    public function sbiSessions(): array
    {
        $kept = 0;
        $disabled = 0;
        if (Schema::hasTable('sbi_token')) {
            $row = DB::table('sbi_token')->where('status', 'Active')->orderBy('id')->first();
            if ($row) {
                $alive = $this->sbiAlive($row->merchant_username, $row->merchant_session);
                if ($alive) {
                    DB::table('sbi_token')->where('id', $row->id)->update(['date' => now()]);
                    $kept++;
                } else {
                    DB::table('sbi_token')->where('id', $row->id)->update(['status' => 'Deactive']);
                    $disabled++;
                }
            }
        }
        GatewayConnection::query()->where('provider', 'sbi')->where('enabled', true)->orderBy('id')->each(function (GatewayConnection $gateway) use (&$kept, &$disabled) {
            $credentials = $gateway->credentials ?? [];
            if ($this->sbiAlive($credentials['username'] ?? '', $credentials['session'] ?? '')) $kept++;
            else {
                $gateway->update(['enabled' => false]);
                $disabled++;
            }
        });

        return compact('kept', 'disabled');
    }

    private function verifyPending(): array
    {
        $checked = 0;
        $confirmed = 0;
        $batch = Order::query()->with('gateway')->where('status', 'PENDING')->whereNotNull('gateway_id')->orderByDesc('create_date')->limit(100)->get();
        $batch->each(function (Order $order) use (&$checked, &$confirmed) {
            $provider = (string) ($order->gateway?->provider ?? '');
            if ($provider === 'paytm') {
                $created = $order->create_date?->getTimestamp() ?? 0;
                if ($created === 0 || (time() - $created) < 15) {
                    return;
                }
            }
            $checked++;
            try {
                $updated = $this->verifier->verify($order, $order->submitted_utr);
                if ($updated->status === 'SUCCESS') $confirmed++;
            } catch (\Throwable $e) {
                Log::warning('Pending payment check failed', ['order_id' => $order->order_id, 'error' => $e->getMessage()]);
            }
        });

        return compact('checked', 'confirmed');
    }

    public function sendOrderWebhook(Order $order, bool $force = false): bool
    {
        if (! Schema::hasTable('webhook_deliveries')) return false;
        $delivery = DB::table('webhook_deliveries')->where('order_id', $order->id)->first();
        if (! $delivery) {
            DB::table('webhook_deliveries')->insertOrIgnore(['order_id' => $order->id, 'created_at' => now(), 'updated_at' => now()]);
            $delivery = DB::table('webhook_deliveries')->where('order_id', $order->id)->first();
        }
        if (! $delivery) return false;
        if ($delivery->delivered_at && ! $force) return true;
        $callback = DB::table('users')->where('id', $order->user_id)->value('callback_url');
        if (! $this->allowedCallback($callback)) {
            DB::table('webhook_deliveries')->where('id', $delivery->id)->update(['attempts' => $delivery->attempts + 1, 'last_error' => 'Callback URL is missing', 'next_attempt_at' => now()->addMinutes(30), 'updated_at' => now()]);

            return false;
        }
        try {
            $response = Http::asForm()->timeout(15)->post($callback, array_merge([
                'status' => $order->status, 'order_id' => $order->order_id, 'customer_mobile' => $order->customer_mobile,
                'amount' => $order->amount, 'utr' => $order->utr, 'remark1' => $order->remark1, 'remark2' => $order->remark2,
            ], $order->gatewayShare()));
            if (! $response->successful()) throw new \RuntimeException('HTTP '.$response->status());
            DB::table('webhook_deliveries')->where('id', $delivery->id)->update(['delivered_at' => now(), 'last_error' => null, 'updated_at' => now()]);
            if (Schema::hasColumn('orders', 'webhook_sent')) DB::table('orders')->where('id', $order->id)->update(['webhook_sent' => 'yes']);
            if (Schema::hasTable('callback_report')) {
                DB::table('callback_report')->insert(['order_id' => $order->order_id, 'request_url' => $callback, 'response' => substr($response->body(), 0, 65000), 'user_token' => $order->user_token, 'mobile' => (string) $order->customer_mobile, 'name' => (string) $order->customer_name, 'date' => now()]);
            }

            return true;
        } catch (\Throwable $e) {
            DB::table('webhook_deliveries')->where('id', $delivery->id)->update(['attempts' => $delivery->attempts + 1, 'last_error' => substr($e->getMessage(), 0, 255), 'next_attempt_at' => now()->addMinutes(5), 'updated_at' => now()]);

            return false;
        }
    }

    private function sendWebhooks(): array
    {
        $sent = 0;
        $failed = 0;
        if (! Schema::hasTable('webhook_deliveries')) return compact('sent', 'failed');
        $rows = DB::table('webhook_deliveries')->whereNull('delivered_at')->where('attempts', '<', 5)
            ->where(function ($query) {
                $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now());
            })->orderBy('id')->limit(50)->get();
        foreach ($rows as $delivery) {
            $order = Order::query()->find($delivery->order_id);
            if (! $order) {
                DB::table('webhook_deliveries')->where('id', $delivery->id)->update(['attempts' => $delivery->attempts + 1, 'last_error' => 'Callback URL is missing', 'next_attempt_at' => now()->addMinutes(30), 'updated_at' => now()]);
                $failed++;
                continue;
            }
            $this->sendOrderWebhook($order) ? $sent++ : $failed++;
        }

        return compact('sent', 'failed');
    }

    private function cleanupLinks(): array
    {
        $links = 0;
        PaymentLink::query()->orderBy('id')->each(function (PaymentLink $link) use (&$links) {
            if ($link->expired()) {
                $link->delete();
                $links++;
            }
        });
        $short = 0;
        if (Schema::hasTable('short_urls') && Schema::hasColumn('short_urls', 'link_type')) {
            $short = DB::table('short_urls')->where('link_type', 'paylink')->where('created_at', '<=', now()->subMinutes(30))->delete();
        }

        return compact('links', 'short');
    }

    private function applyPlans(): array
    {
        $activated = app(PlanService::class)->syncPending();
        $cancelled = 0;
        if (! Schema::hasTable('plan_orders')) return compact('activated', 'cancelled');
        foreach (DB::table('plan_orders')->where('status', 'pending')->get() as $plan) {
            $status = Order::query()->where('order_id', $plan->order_id)->where('user_id', $plan->user_id)->value('status');
            if ($status === 'SUCCESS') {
                $months = match ((int) $plan->plan_id) { 2 => 3, 4 => 12, default => 1 };
                $user = DB::table('users')->where('id', $plan->user_id)->first();
                if ($user) {
                    $updates = [];
                    if (in_array((int) $plan->plan_id, [1, 2], true) && Schema::hasColumn('users', 'expiry')) {
                        $updates['expiry'] = \Illuminate\Support\Carbon::parse($user->expiry ?: today())->addMonths($months)->toDateString();
                    }
                    if (in_array((int) $plan->plan_id, [3, 4], true)) {
                        if (Schema::hasColumn('users', 'expiry')) $updates['expiry'] = \Illuminate\Support\Carbon::parse($user->expiry ?: today())->addMonths($months)->toDateString();
                        if (Schema::hasColumn('users', 'vip_expiry')) $updates['vip_expiry'] = \Illuminate\Support\Carbon::parse($user->vip_expiry ?: today())->addMonths($months)->toDateString();
                        if (Schema::hasColumn('users', 'route_2')) $updates['route_2'] = 'on';
                    }
                    if ($updates) DB::table('users')->where('id', $user->id)->update($updates);
                }
                DB::table('plan_orders')->where('order_id', $plan->order_id)->update(['status' => 'success']);
                $activated++;
            } elseif ($status === 'FAILURE') {
                DB::table('plan_orders')->where('order_id', $plan->order_id)->update(['status' => 'cancel']);
                $cancelled++;
            }
        }

        return compact('activated', 'cancelled');
    }

    private function notifyPayments(): array
    {
        $orders = 0;
        $plans = 0;
        $payouts = 0;
        if (Schema::hasColumn('orders', 'notifi_send') && Schema::hasColumn('users', 'telegram_chat_id')) {
            foreach (DB::table('orders')->where('notifi_send', 'no')->where('status', 'SUCCESS')->get() as $order) {
                $chat = DB::table('users')->where('id', $order->user_id)->when(Schema::hasColumn('users', 'telegram_subscribed'), fn ($q) => $q->where('telegram_subscribed', 'on'))->value('telegram_chat_id');
                if ($this->telegram($chat, 'Payment received for order '.$order->order_id.' amount '.$order->amount.'.')) {
                    DB::table('orders')->where('id', $order->id)->update(['notifi_send' => 'yes']);
                    $orders++;
                }
            }
        }
        if (Schema::hasTable('plan_orders') && Schema::hasColumn('plan_orders', 'notifi_send')) {
            foreach (DB::table('plan_orders')->where('notifi_send', 'no')->where('status', 'success')->get() as $plan) {
                $chat = Schema::hasColumn('users', 'telegram_chat_id') ? DB::table('users')->where('id', $plan->user_id)->value('telegram_chat_id') : null;
                if ($this->telegram($chat, 'Plan '.$plan->plan_id.' is active for order '.$plan->order_id.'.')) {
                    DB::table('plan_orders')->where('order_id', $plan->order_id)->update(['notifi_send' => 'yes']);
                    $plans++;
                }
            }
        }
        foreach (['withdrawals' => 'bank_account_number', 'withdrawals_upi' => 'upi_id'] as $table => $detail) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'notifi_send')) continue;
            foreach (DB::table($table)->where('notifi_send', 'no')->where('status', 'completed')->get() as $row) {
                $chat = Schema::hasColumn('users', 'telegram_chat_id') ? DB::table('users')->where('id', $row->user_id)->value('telegram_chat_id') : null;
                if ($this->telegram($chat, 'Payout '.$row->withdraw_id.' for '.$row->amount.' is complete.')) {
                    DB::table($table)->where('withdraw_id', $row->withdraw_id)->update(['notifi_send' => 'yes']);
                    $payouts++;
                }
            }
        }

        return compact('orders', 'plans', 'payouts');
    }

    private function hdfcSession(?string $phone, ?string $device, ?string $pin): ?string
    {
        if (! $phone || ! $device || ! $pin) return null;
        try {
            $session = $this->hdfc->request('OneAppAuth/v3/ValidateUser', ['loginId' => $phone, 'appVersion' => '7.0.0', 'devicePlatform' => 'android'], ['deviceid' => $device]);
            $id = $session['sessionId'] ?? '';
            $login = $id ? $this->hdfc->request('OneAppAuth/VerifyPin', ['loginId' => $phone, 'authType' => 'mPin', 'mPin' => $pin, 'fcmToken' => '', 'appInstanceId' => '', 'simID' => ''], ['sessionid' => $id]) : [];
            return strtolower($login['status'] ?? '') === 'success' ? $id : null;
        } catch (\Throwable $e) {
            Log::warning('HDFC session refresh failed', ['phone' => $phone, 'error' => $e->getMessage()]);
            return null;
        }
    }

    private function bharatpeVpa(array $credentials): ?string
    {
        if (empty($credentials['token'])) return null;
        try {
            $upi = app(\App\Services\Payments\BharatPeService::class)->lookupUpi($credentials);
            if ($upi !== '') {
                return $upi;
            }
            $data = $this->services->bharatpe($credentials);
            $id = $data['data']['transactions'][0]['payeeIdentifier'] ?? null;
            if (! is_string($id) || $id === '') {
                return null;
            }

            return app(\App\Services\Payments\BharatPeService::class)->normalizeUpi($id);
        } catch (\Throwable $e) {
            Log::warning('BharatPe UPI lookup failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function phonepeVpa(GatewayConnection $gateway): ?string
    {
        try {
            $data = $this->phonepe->transactions($gateway);
            $id = data_get($data, 'data.results.0.merchantDetails.qrCodeId');
            return $id ? $id.'@ybl' : null;
        } catch (\Throwable $e) {
            Log::warning('PhonePe UPI lookup failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function hdfcVpa(string $session): ?string
    {
        if ($session === '') return null;
        try {
            $data = $this->hdfc->request('HDFC360/user-terminal-info', [], ['sessionid' => $session]);
            return $this->findVpa($data);
        } catch (\Throwable $e) {
            Log::warning('HDFC UPI lookup failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function findVpa(mixed $value): ?string
    {
        if (is_string($value) && str_contains($value, '@')) return $value;
        if (! is_array($value)) return null;
        foreach ($value as $item) {
            $found = $this->findVpa($item);
            if ($found) return $found;
        }
        return null;
    }

    private function sbiAlive(?string $username, ?string $session): bool
    {
        if (! $username || ! $session) return false;
        try {
            $data = $this->services->sbi('GetProfileDetails', ['MID' => $username, 'GUID' => $session, 'UserName' => $username]);
            return ! empty($data['Result']);
        } catch (\Throwable $e) {
            Log::warning('SBI session check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function allowedCallback(?string $url): bool
    {
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) return false;
        $hosts = config('payments.callback_hosts');
        return $hosts === [] || in_array(parse_url($url, PHP_URL_HOST), $hosts, true);
    }

    private function telegram(?string $chatId, string $message): bool
    {
        $token = config('payments.telegram_bot_token');
        if (! $token || ! $chatId) return false;
        try {
            return Http::asForm()->timeout(15)->post('https://api.telegram.org/bot'.$token.'/sendMessage', ['chat_id' => $chatId, 'text' => $message])->successful();
        } catch (\Throwable $e) {
            Log::warning('Telegram notice failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
