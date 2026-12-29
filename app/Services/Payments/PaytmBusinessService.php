<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaytmBusinessService
{
    public function context(array $credentials): array
    {
        $json = $this->request($credentials, 'GET', '/api/v1/context');
        $mid = (string) ($json['currentMerchant']['mid'] ?? $json['merchants'][0]['mid'] ?? '');
        if ($mid === '') {
            throw ValidationException::withMessages(['cookie' => 'Paytm Business session is invalid or expired. Export a fresh Cookie header from dashboard.paytm.com.']);
        }

        return $json;
    }

    private function contextWithRetry(array $credentials): array
    {
        $last = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return $this->context($credentials);
            } catch (ValidationException $e) {
                $last = $e;
                if ($attempt < 3) {
                    usleep(600000);
                }
            }
        }

        throw $last ?? ValidationException::withMessages(['cookie' => 'Paytm Business session is invalid or expired. Login again.']);
    }

    public function resolveMid(array $credentials): string
    {
        $context = $this->context($credentials);
        $resolved = (string) ($context['currentMerchant']['mid'] ?? $context['merchants'][0]['mid'] ?? '');
        $provided = trim((string) ($credentials['MID'] ?? ''));
        if ($provided !== '' && strcasecmp($provided, $resolved) !== 0) {
            throw ValidationException::withMessages(['MID' => 'MID does not match the logged-in Paytm merchant ('.$resolved.').']);
        }

        return $provided !== '' ? $provided : $resolved;
    }

    /** Connect with dashboard Cookie only; MID / name / phone / UPI come from /api/v1/context. */
    public function connect(array $credentials): array
    {
        $cookie = trim((string) ($credentials['cookie'] ?? ''));
        if ($cookie === '') {
            throw ValidationException::withMessages(['cookie' => 'Paste the Cookie header from dashboard.paytm.com.']);
        }
        $context = $this->contextWithRetry(['cookie' => $cookie]);
        $merchant = is_array($context['currentMerchant'] ?? null)
            ? $context['currentMerchant']
            : (is_array($context['merchants'][0] ?? null) ? $context['merchants'][0] : []);
        $mid = (string) ($merchant['mid'] ?? '');
        if ($mid === '') {
            throw ValidationException::withMessages(['cookie' => 'Paytm Business session is invalid or expired. Export a fresh Cookie header.']);
        }
        $creds = ['MID' => $mid, 'cookie' => $cookie];
        $this->transactions($creds);

        $name = trim((string) ($merchant['name'] ?? ''));
        if ($name === '') {
            $name = trim(trim((string) ($context['fname'] ?? '')).' '.trim((string) ($context['lname'] ?? '')));
        }
        if ($name === '') {
            $name = 'Paytm '.$mid;
        }

        $phone = preg_replace('/\D+/', '', (string) ($context['mobile'] ?? $merchant['mobile'] ?? $merchant['phone'] ?? '')) ?: '';
        if (strlen($phone) > 10) {
            $phone = substr($phone, -10);
        }

        $upi = $this->merchantUpi($creds);
        if ($upi === '') {
            $upi = $this->findUpi($context);
        }
        if ($upi === '') {
            throw ValidationException::withMessages([
                'cookie' => 'Paytm session works, but no UPI QR VPA was found. Open dashboard QR codes and try again.',
            ]);
        }

        return [
            'credentials' => $creds,
            'display_name' => mb_substr($name, 0, 80),
            'phone' => strlen($phone) === 10 ? $phone : null,
            'upi_id' => $upi,
        ];
    }

    /** Active merchant receive VPA from dashboard QR list. */
    public function merchantUpi(array $credentials): string
    {
        try {
            $json = $this->request($credentials, 'GET', '/api/v4/qrcode/fetch');
        } catch (\Throwable) {
            return '';
        }
        if ((string) ($json['statusCode'] ?? '') !== '200' && strtoupper((string) ($json['statusMessage'] ?? '')) !== 'SUCCESS') {
            // Some responses only set statusMessage SUCCESS with statusCode 200 as string.
            if (! is_array($json['response'] ?? null)) {
                return '';
            }
        }
        $rows = is_array($json['response'] ?? null) ? $json['response'] : [];
        $candidates = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            if ((int) ($row['status'] ?? 0) !== 1) {
                continue;
            }
            $vpa = trim((string) ($row['vpa'] ?? ''));
            if ($vpa === '' || ! str_contains($vpa, '@')) {
                continue;
            }
            $score = 0;
            if (trim((string) ($row['displayName'] ?? '')) !== '') {
                $score += 3;
            }
            $handle = strtolower((string) strstr($vpa, '@'));
            if (in_array($handle, ['@pty', '@ptys', '@paytm'], true)) {
                $score += 2;
            }
            if (str_starts_with(strtolower($vpa), 'paytm.')) {
                $score += 1;
            }
            $candidates[] = ['vpa' => $vpa, 'score' => $score];
        }
        if ($candidates === []) {
            return $this->findUpi($json);
        }
        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $candidates[0]['vpa'];
    }

    private function findUpi(mixed $payload): string
    {
        $found = '';
        $walk = function ($node) use (&$walk, &$found): void {
            if ($found !== '') {
                return;
            }
            if (is_string($node)) {
                $value = trim($node);
                if ($value !== '' && preg_match('/^[a-zA-Z0-9._-]{2,100}@[a-zA-Z0-9.-]{2,50}$/D', $value)) {
                    $found = $value;
                }

                return;
            }
            if (! is_array($node)) {
                return;
            }
            foreach (['vpa', 'upi', 'upiId', 'upi_id', 'upiID', 'virtualPaymentAddr', 'merchantVpa', 'qrVpa', 'payeeVpa', 'pa'] as $key) {
                if (isset($node[$key]) && is_string($node[$key])) {
                    $walk($node[$key]);
                    if ($found !== '') {
                        return;
                    }
                }
            }
            foreach ($node as $value) {
                $walk($value);
                if ($found !== '') {
                    return;
                }
            }
        };
        $walk($payload);

        return $found;
    }

    public function transactions(array $credentials, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): array
    {
        $from ??= now('Asia/Kolkata')->startOfDay();
        $to ??= now('Asia/Kolkata')->endOfDay();
        $body = [
            'orderCreatedStartTime' => $from->format('Y-m-d\\TH:i:sP'),
            'orderCreatedEndTime' => $to->format('Y-m-d\\TH:i:sP'),
            'pageNum' => 1,
            'pageSize' => 50,
            'isSort' => true,
            'orderStatusList' => ['SUCCESS'],
            'bizTypeList' => ['ACQUIRING'],
        ];
        // The dashboard moved to /api/v4/order/list; v3 stays as a fallback.
        $firstError = null;
        foreach (['/api/v4/order/list', '/api/v3/order/list'] as $path) {
            try {
                $json = $this->request($credentials, 'POST', $path, $body);
                if ($path === '/api/v4/order/list' && isset($json['resultInfo']['resultStatus']) && $json['resultInfo']['resultStatus'] !== 'S') {
                    // Dashboard UI requests at most 20 rows per page.
                    $json = $this->request($credentials, 'POST', $path, ['pageSize' => 20] + $body);
                }
                if (($json['resultInfo']['resultStatus'] ?? '') === 'S') {
                    return $json['orderList'] ?? [];
                }
                $this->logFailure($path, ['keys' => array_keys($json), 'result' => $json['resultInfo']['resultCode'] ?? null]);
                $message = $json['resultInfo']['resultMsg'] ?? null;
                throw ValidationException::withMessages(['cookie' => is_string($message) && $message !== '' ? $message : 'Paytm Business rejected the session.']);
            } catch (ValidationException $e) {
                $firstError ??= $e;
            }
        }

        throw $firstError;
    }

    public function detail(array $credentials, string $bizOrderId): array
    {
        $json = $this->request($credentials, 'POST', '/api/v4/order/detail', ['bizOrderId' => $bizOrderId]);
        if (($json['resultInfo']['resultStatus'] ?? '') !== 'S') {
            throw ValidationException::withMessages(['cookie' => (string) ($json['resultInfo']['resultMsg'] ?? 'Paytm Business could not load the payment.')]);
        }

        return $this->unwrapOrderPayload($json);
    }

    /** Prefer order/detail by Paytm TXNID (bizOrderId); else search today's SUCCESS list. */
    public function enrichPayment(Order $order, array $credentials, ?string $txnId = null): ?array
    {
        $txnId = trim((string) $txnId);
        if ($txnId !== '') {
            try {
                // Enrich after securegw success: keep VPA/additionalInfo even if UTR key differs.
                $parsed = $this->parseDetail($this->detail($credentials, $txnId), null, requireUtr: false);
                if ($parsed !== null && (
                    ($parsed['vpa'] ?? '') !== ''
                    || ($parsed['name'] ?? '') !== ''
                    || ! empty($parsed['additionalInfo'])
                    || ($parsed['utr'] ?? '') !== ''
                )) {
                    return $parsed;
                }
            } catch (\Throwable) {
                // Fall through to list match.
            }
        }

        return $this->match($order, $credentials);
    }

    public function match(Order $order, array $credentials): ?array
    {
        $rows = $this->transactions(
            $credentials,
            $order->create_date?->copy()->timezone('Asia/Kolkata')->subDay()->startOfDay() ?: now('Asia/Kolkata')->subDay()->startOfDay(),
            now('Asia/Kolkata')->endOfDay()
        );
        $reference = (string) ($order->paytm_txn_ref ?: $order->byteTransactionId);
        $amountPaise = (string) Money::paise($order->amount);
        foreach ($rows as $row) {
            if (($row['orderStatus'] ?? '') !== 'SUCCESS') {
                continue;
            }
            $comment = (string) ($row['additionalInfo']['comment'] ?? '');
            $merchantTransId = (string) ($row['merchantTransId'] ?? '');
            $sameAmount = (string) ($row['payMoneyAmount']['value'] ?? '') === $amountPaise;
            $sameRef = $reference !== '' && ($comment === $reference || $merchantTransId === $reference || str_contains($comment, $reference) || str_contains($merchantTransId, $reference));
            if (! $sameAmount) {
                continue;
            }
            if ($reference !== '' && ! $sameRef) {
                continue;
            }
            $detail = [];
            try {
                $detail = $this->detail($credentials, (string) ($row['bizOrderId'] ?? ''));
            } catch (\Throwable) {
                $detail = $row;
            }
            $parsed = $this->parseDetail($detail, $row, requireUtr: true);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    private function unwrapOrderPayload(array $json): array
    {
        foreach (['orderDetail', 'order', 'data', 'bizOrder'] as $key) {
            if (! empty($json[$key]) && is_array($json[$key])) {
                $nested = $json[$key];
                // Prefer nested when it carries payer fields.
                if (isset($nested['additionalInfo']) || isset($nested['bizOrderId']) || isset($nested['payMoneyAmount'])) {
                    return $nested + ['resultInfo' => $json['resultInfo'] ?? null];
                }
            }
        }

        return $json;
    }

    private function parseDetail(array $detail, ?array $row, bool $requireUtr = true): ?array
    {
        $detail = $this->unwrapOrderPayload($detail);
        $info = $detail['additionalInfo'] ?? ($row['additionalInfo'] ?? []);
        if (! is_array($info)) {
            $info = [];
        }
        $utr = trim((string) (
            $info['rrn']
            ?? $info['rrnCode']
            ?? data_get($detail, 'paymentOrderList.0.paymentDetailList.0.bankReferenceNo')
            ?? data_get($detail, 'paymentOrderList.0.bankReferenceNo')
            ?? ''
        ));
        if ($requireUtr && $utr === '') {
            return null;
        }
        $amountRaw = $detail['payMoneyAmount']['value'] ?? ($row['payMoneyAmount']['value'] ?? null);
        $amount = $amountRaw !== null ? Money::decimal((int) $amountRaw) : null;
        $vpa = trim((string) ($info['virtualPaymentAddr'] ?? $info['payerVpa'] ?? $info['vpa'] ?? ''));

        return [
            'utr' => $utr,
            'amount' => $amount,
            'transactionId' => (string) ($detail['bizOrderId'] ?? $row['bizOrderId'] ?? $utr),
            'vpa' => $vpa,
            'name' => trim((string) ($info['customerName'] ?? $info['payerName'] ?? '')),
            'collectionMode' => (string) ($info['collectionMode'] ?? $info['payMethod'] ?? 'UPI'),
            'payerPSP' => (string) ($info['payerPSP'] ?? ''),
            'additionalInfo' => $info,
        ];
    }

    private function request(array $credentials, string $method, string $path, ?array $body = null): array
    {
        $cookie = trim((string) ($credentials['cookie'] ?? ''));
        if ($cookie === '') throw ValidationException::withMessages(['cookie' => 'Paytm Business cookie is missing.']);
        $xsrf = $this->cookieValue($cookie, 'XSRF-TOKEN');
        if ($xsrf === '') throw ValidationException::withMessages(['cookie' => 'Paytm cookie must include XSRF-TOKEN. Export cookies while logged into dashboard.paytm.com.']);
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Cache-Control' => 'no-cache',
            'Pragma' => 'no-cache',
            'X-XSRF-TOKEN' => $xsrf,
            'x-ump-version' => (string) ($credentials['umpVersion'] ?? '4'),
            'Cookie' => $cookie,
            'Origin' => 'https://dashboard.paytm.com',
            'Referer' => 'https://dashboard.paytm.com/next/transactions',
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36',
        ];
        if ($mw = $this->cookieValue($cookie, 'X-MW-TOKEN')) $headers['X-MW-TOKEN'] = $mw;
        $pending = Http::timeout(25)->connectTimeout(8)->withHeaders($headers);
        $response = $method === 'GET'
            ? $pending->get('https://dashboard.paytm.com'.$path)
            : $pending->withBody(json_encode($body ?? (object) [], JSON_UNESCAPED_SLASHES), 'application/json')->send($method, 'https://dashboard.paytm.com'.$path);
        $json = $response->json();
        if (! is_array($json)) {
            $raw = (string) $response->body();
            $title = preg_match('/<title[^>]*>(.*?)<\/title>/is', $raw, $m) ? mb_substr(trim(strip_tags($m[1])), 0, 80) : null;
            $this->logFailure($path, [
                'method' => $method,
                'status' => $response->status(),
                'content_type' => $response->header('Content-Type'),
                'server' => $response->header('Server'),
                'final_path' => parse_url((string) $response->effectiveUri(), PHP_URL_PATH),
                'body_length' => strlen($raw),
                'title' => $title,
            ]);
            throw ValidationException::withMessages(['cookie' => 'Paytm Business returned an unreadable response from '.$path.' (HTTP '.$response->status().'). Try again or login again.']);
        }

        return $json;
    }

    /** Record failure metadata only (never cookies or bodies), at most once a minute per endpoint. */
    private function logFailure(string $path, array $context): void
    {
        try {
            if (Cache::add('paytm-failure:'.$path, 1, 60)) {
                Log::warning('Paytm dashboard request failed', ['path' => $path] + $context);
            }
        } catch (\Throwable) {
            // Diagnostics must not break payment checks.
        }
    }

    private function cookieValue(string $cookieHeader, string $name): string
    {
        if (! preg_match('/(?:^|;\\s*)'.preg_quote($name, '/').'=([^;]+)/', $cookieHeader, $m)) return '';

        return urldecode(trim($m[1]));
    }
}
