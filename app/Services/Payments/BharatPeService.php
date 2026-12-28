<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BharatPeService
{
    private const ENTERPRISE = 'https://api-enterprise.bharatpe.in';
    private const MERCHANT = 'https://api-merchant.bharatpe.in/merchant';
    private const TESSERACT = 'https://payments-tesseract.bharatpe.in';
    private const APP_VERSION = '2.9.12';
    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36';

    public function sendOtp(string $phone): array
    {
        $phone = preg_replace('/\D+/', '', $phone) ?: '';
        if (strlen($phone) !== 10) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid 10-digit BharatPe merchant mobile number.']);
        }

        $deviceId = (string) Str::uuid();
        $pat = $this->csrf();
        $json = $this->enterprise('POST', '/api/v3/auth/request-otp', [
            'mobile' => $phone,
            'journey' => 'LOGIN_GENERATE_OTP',
        ], $pat);

        $uuid = (string) data_get($json, 'data.uuid', data_get($json, 'uuid', ''));
        if ($uuid === '' || (($json['success'] ?? true) === false)) {
            throw ValidationException::withMessages(['phone' => $this->errorMessage($json, 'BharatPe could not send the OTP.')]);
        }

        return [
            'phone' => $phone,
            'uuid' => $uuid,
            'pat' => $pat,
            'device_id' => $deviceId,
            'otp_hint' => $phone,
        ];
    }

    public function verifyOtp(array $pending, string $otp): array
    {
        $otp = preg_replace('/\D+/', '', $otp) ?: '';
        if (strlen($otp) < 4) {
            throw ValidationException::withMessages(['otp' => 'Enter the 4-digit BharatPe OTP.']);
        }

        $pat = (string) ($pending['pat'] ?? $this->csrf());
        $json = $this->enterprise('POST', '/api/v3/auth/verify-otp', [
            'mobile' => (string) ($pending['phone'] ?? ''),
            'otp' => $otp,
            'uuid' => (string) ($pending['uuid'] ?? ''),
            'journey' => 'LOGIN_GENERATE_OTP',
            'appVersion' => self::APP_VERSION,
            'deviceInfo' => [
                'deviceId' => (string) ($pending['device_id'] ?? Str::uuid()),
                'platform' => 'web',
                'version' => '1',
            ],
        ], $pat);

        $token = (string) (data_get($json, 'data.accessToken') ?: data_get($json, 'accessToken') ?: '');
        $refresh = (string) (data_get($json, 'data.refreshToken') ?: data_get($json, 'refreshToken') ?: '');
        if ($token === '') {
            throw ValidationException::withMessages(['otp' => $this->errorMessage($json, 'BharatPe rejected the OTP.')]);
        }

        return [
            'token' => $token,
            'refresh_token' => $refresh,
            'cookie' => '',
            'phone' => (string) ($pending['phone'] ?? ''),
        ];
    }

    /** Connect with a dashboard access token; merchant ID, name, phone and UPI load automatically. */
    public function connect(array $credentials): array
    {
        $token = trim((string) ($credentials['token'] ?? ''));
        if ($token === '') {
            throw ValidationException::withMessages(['token' => 'Paste the BharatPe access token, or connect with mobile OTP.']);
        }

        $creds = [
            'token' => $token,
            'refresh_token' => trim((string) ($credentials['refresh_token'] ?? '')),
            'cookie' => trim((string) ($credentials['cookie'] ?? '')),
            'merchantId' => trim((string) ($credentials['merchantId'] ?? '')),
        ];

        $user = $this->userInfo($creds);
        $merchant = $this->merchantInfo($creds);
        if ($user === [] && $merchant === []) {
            throw ValidationException::withMessages(['token' => 'BharatPe rejected the access token. Connect with mobile OTP or paste a fresh token.']);
        }
        $merchantId = trim((string) (
            $creds['merchantId']
            ?: data_get($merchant, 'merchantId')
            ?: data_get($merchant, 'merchant_id')
            ?: data_get($merchant, 'data.merchantId')
            ?: data_get($user, 'merchant_id')
            ?: data_get($user, 'merchantId')
            ?: ''
        ));
        if ($merchantId === '') {
            throw ValidationException::withMessages(['token' => 'BharatPe session works, but merchant ID could not be loaded. Reconnect with OTP.']);
        }
        $creds['merchantId'] = $merchantId;
        $business = $this->businessInfo($creds);
        if ($merchant === []) {
            $merchant = $business;
        }

        try {
            $this->assertTransactions($creds);
        } catch (ValidationException $e) {
            $fresh = $this->refresh($creds);
            if (($fresh['token'] ?? '') !== '' && ($fresh['token'] ?? '') !== ($creds['token'] ?? '')) {
                $creds = $fresh;
                $this->assertTransactions($creds);
            } else {
                throw $e;
            }
        }

        $upi = $this->merchantUpi($creds);
        if ($upi === '') {
            $upi = $this->findUpi($business);
        }
        if ($upi === '') {
            $upi = $this->findUpi($merchant) ?: $this->findUpi($user);
        }
        if ($upi === '') {
            $upi = $this->upiFromTransactions($creds);
        }
        $provided = trim((string) ($credentials['upi_id'] ?? ''));
        if ($upi === '' && $provided !== '') {
            $upi = $provided;
        }
        $upi = $this->normalizeUpi($upi);
        if ($upi === '' || ! str_contains($upi, '@')) {
            throw ValidationException::withMessages([
                'token' => 'BharatPe session works, but no merchant UPI ID was found. Open the BharatPe QR page and try again.',
            ]);
        }

        $name = trim((string) (
            data_get($business, 'businessName')
            ?: data_get($business, 'business_name')
            ?: data_get($merchant, 'businessName')
            ?: data_get($merchant, 'businessname')
            ?: data_get($merchant, 'merchantName')
            ?: data_get($merchant, 'merchantname')
            ?: data_get($user, 'business_name')
            ?: data_get($user, 'name')
            ?: data_get($user, 'username')
            ?: ''
        ));
        if ($name === '') {
            $name = 'BharatPe '.$merchantId;
        }

        $phone = preg_replace('/\D+/', '', (string) (
            $credentials['phone']
            ?? data_get($user, 'mobile')
            ?? data_get($merchant, 'mobile')
            ?? ''
        )) ?: '';
        if (strlen($phone) > 10) {
            $phone = substr($phone, -10);
        }

        return [
            'credentials' => $creds,
            'display_name' => mb_substr($name, 0, 80),
            'phone' => strlen($phone) === 10 ? $phone : null,
            'upi_id' => $upi,
        ];
    }

    public function transactions(array $credentials): array
    {
        $token = trim((string) ($credentials['token'] ?? ''));
        if ($token === '') {
            throw ValidationException::withMessages(['token' => 'BharatPe token is missing.']);
        }

        $query = [
            'module' => 'PAYMENT_QR',
            'sDate' => today()->subDays(2)->toDateString(),
            'eDate' => today()->addDay()->toDateString(),
        ];
        if (! empty($credentials['merchantId'])) {
            $query['merchantId'] = $credentials['merchantId'];
        }

        $headers = $this->tesseractHeaders($credentials);
        try {
            $response = Http::timeout(25)->connectTimeout(8)->withHeaders($headers)
                ->get(self::TESSERACT.'/api/v1/merchant/transactions', $query);
            $json = $response->json();
            if (is_array($json) && (($json['status'] ?? false) === true || ($json['message'] ?? '') === 'SUCCESS')) {
                return $json;
            }
            $bearer = $headers;
            $bearer['token'] = 'Bearer '.$token;
            $response = Http::timeout(25)->connectTimeout(8)->withHeaders($bearer)
                ->get(self::TESSERACT.'/api/v1/merchant/transactions', $query);
            $json = $response->json();
            if (is_array($json) && (($json['status'] ?? false) === true || ($json['message'] ?? '') === 'SUCCESS')) {
                return $json;
            }
        } catch (\Throwable) {
            $json = null;
        }

        $listing = Http::timeout(25)->connectTimeout(8)->withHeaders($headers + ['Content-Type' => 'application/json'])
            ->post(self::TESSERACT.'/api/v1/merchantGroup/getListing', [
                'sDate' => today()->subDays(2)->toDateString(),
                'eDate' => today()->addDay()->toDateString(),
                'pageSize' => 50,
                'pageCount' => 0,
            ])->json();

        return $this->normalizeListing(is_array($listing) ? $listing : [], is_array($json ?? null) ? $json : []);
    }

    public function transactionDetail(array $credentials, string|int $transactionId): array
    {
        $merchantId = trim((string) ($credentials['merchantId'] ?? ''));
        if ($transactionId === '' || $transactionId === 0) {
            return [];
        }
        try {
            $response = Http::timeout(20)->connectTimeout(8)->withHeaders($this->tesseractHeaders($credentials))
                ->get(self::TESSERACT.'/api/v1/merchant/transactions/'.$transactionId, [
                    'module' => 'PAYMENT_QR',
                    'merchantId' => $merchantId,
                ]);
            $json = $response->json();
            if (! is_array($json)) {
                return [];
            }

            return is_array($json['data'] ?? null) ? $json['data'] : $json;
        } catch (\Throwable) {
            return [];
        }
    }

    public function refresh(array $credentials): array
    {
        $token = trim((string) ($credentials['token'] ?? ''));
        $refresh = trim((string) ($credentials['refresh_token'] ?? ''));
        if ($token === '' || $refresh === '') {
            return $credentials;
        }

        $json = $this->enterprise('POST', '/api/v3/auth/login/refresh', [
            'accessToken' => $token,
            'refreshToken' => $refresh,
        ]);
        $next = (string) (data_get($json, 'data.accessToken') ?: data_get($json, 'accessToken') ?: '');
        $nextRefresh = (string) (data_get($json, 'data.refreshToken') ?: data_get($json, 'refreshToken') ?: $refresh);
        if ($next === '') {
            return $credentials;
        }

        $credentials['token'] = $next;
        $credentials['refresh_token'] = $nextRefresh;

        return $credentials;
    }

    public function lookupUpi(array $credentials): string
    {
        $upi = $this->merchantUpi($credentials);
        if ($upi !== '') {
            return $this->normalizeUpi($upi);
        }
        $upi = $this->findUpi($this->merchantInfo($credentials));
        if ($upi !== '') {
            return $this->normalizeUpi($upi);
        }

        return $this->upiFromTransactions($credentials);
    }

    /**
     * Current BharatPe merchant QRs use BHARATPE<code>@unitype.
     * Transaction payeeIdentifier is that local part without the handle.
     * Older guesses used @fbpe, which UPI apps reject as an unknown receiver.
     */
    public function normalizeUpi(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/[?&]pa=([^&]+)/', $value, $match)) {
            $value = urldecode($match[1]);
        }

        $handle = 'unitype';
        $local = $value;
        if (str_contains($value, '@')) {
            [$local, $handle] = explode('@', $value, 2);
        }
        $local = trim($local);
        $handle = strtolower(trim($handle)) ?: 'unitype';

        if (preg_match('/^bharatpe/i', $local)) {
            if ($handle === 'fbpe') {
                $handle = 'unitype';
                if (preg_match('/^bharatpe\.([a-z0-9]+)$/i', $local, $match)) {
                    $local = 'BHARATPE'.$match[1];
                }
            }
            if (preg_match('/^bharatpe(.*)$/i', $local, $match)) {
                $local = 'BHARATPE'.$match[1];
            }
        } elseif (! str_contains($value, '@')) {
            $handle = 'unitype';
        }

        if ($local === '' || $handle === '') {
            return '';
        }

        return $local.'@'.$handle;
    }

    public function findUpi(mixed $payload): string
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
                } elseif (preg_match('/[?&]pa=([^&]+)/', $value, $m)) {
                    $pa = urldecode($m[1]);
                    if (preg_match('/^[a-zA-Z0-9._-]{2,100}@[a-zA-Z0-9.-]{2,50}$/D', $pa)) {
                        $found = $pa;
                    }
                }

                return;
            }
            if (! is_array($node)) {
                return;
            }
            foreach (['vpa', 'fullVpa', 'upi', 'upiId', 'upi_id', 'upiID', 'merchantVpa', 'qrVpa', 'payeeVpa', 'pa'] as $key) {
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

        return $found !== '' ? $this->normalizeUpi($found) : '';
    }

    private function merchantUpi(array $credentials): string
    {
        foreach ([
            fn () => $this->enterpriseAuth('POST', '/api/v3/terminal/listAndVpa', $credentials, []),
            fn () => $this->enterpriseAuth('GET', '/api/v3/store/orderQrInfo', $credentials),
            fn () => $this->enterpriseAuth('POST', '/api/v3/user/stores', $credentials, ['merchant_ids' => []]),
        ] as $call) {
            try {
                $upi = $this->findUpi($call());
                if ($upi !== '') {
                    return $upi;
                }
            } catch (\Throwable) {
                // Try the next BharatPe profile endpoint.
            }
        }

        return '';
    }

    private function upiFromTransactions(array $credentials): string
    {
        try {
            $data = $this->transactions($credentials);
        } catch (\Throwable) {
            return '';
        }
        $id = data_get($data, 'data.transactions.0.payeeIdentifier');
        if (is_string($id) && $id !== '') {
            return $this->normalizeUpi($id);
        }

        return $this->findUpi($data);
    }

    private function assertTransactions(array $credentials): void
    {
        try {
            $data = $this->transactions($credentials);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['token' => 'BharatPe rejected the connection details.']);
        }
        if (($data['status'] ?? false) !== true && ($data['message'] ?? '') !== 'SUCCESS') {
            $message = trim((string) ($data['message'] ?? ''));
            throw ValidationException::withMessages([
                'token' => $message !== '' ? 'BharatPe: '.$message.'. Login again.' : 'BharatPe rejected the connection details. Login again.',
            ]);
        }
    }

    private function userInfo(array $credentials): array
    {
        try {
            return $this->enterpriseAuth('GET', '/api/v3/user/info', $credentials);
        } catch (\Throwable) {
            return [];
        }
    }

    private function merchantInfo(array $credentials): array
    {
        try {
            $response = Http::timeout(25)->connectTimeout(8)->withHeaders([
                'token' => $credentials['token'],
                'Accept' => 'application/json',
                'Origin' => 'https://business.bharatpe.in',
                'Referer' => 'https://business.bharatpe.in/',
                'User-Agent' => self::UA,
            ])->get(self::MERCHANT.'/v3/getmerchantinfo');
            if ($response->failed()) {
                return [];
            }
            $json = $response->json();

            return is_array($json) ? (is_array($json['data'] ?? null) ? $json['data'] : $json) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function businessInfo(array $credentials): array
    {
        $merchantId = trim((string) ($credentials['merchantId'] ?? ''));
        if ($merchantId === '') {
            return [];
        }
        try {
            return $this->enterpriseAuth('GET', '/api/v3/business-info', $credentials, ['merchantId' => $merchantId]);
        } catch (\Throwable) {
            return [];
        }
    }

    private function csrf(): string
    {
        $json = $this->enterprise('GET', '/api/v3/auth/csrf');
        $pat = (string) ($json['pat'] ?? data_get($json, 'data.pat') ?? '');
        if ($pat === '') {
            throw ValidationException::withMessages(['phone' => 'BharatPe login is unavailable right now. Try again.']);
        }

        return $pat;
    }

    private function enterprise(string $method, string $path, ?array $body = null, ?string $pat = null): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Origin' => 'https://business.bharatpe.in',
            'Referer' => 'https://business.bharatpe.in/',
            'User-Agent' => self::UA,
        ];
        if ($pat) {
            $headers['x-csrf-token'] = $pat;
        }
        $pending = Http::timeout(25)->connectTimeout(8)->withHeaders($headers);
        $response = $method === 'GET'
            ? $pending->get(self::ENTERPRISE.$path)
            : $pending->post(self::ENTERPRISE.$path, $body ?? []);

        return $this->json($response, 'BharatPe returned an unreadable response.');
    }

    private function enterpriseAuth(string $method, string $path, array $credentials, ?array $body = null): array
    {
        $token = trim((string) ($credentials['token'] ?? ''));
        $pending = Http::timeout(25)->connectTimeout(8)->withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'token' => 'Bearer '.$token,
            'Origin' => 'https://business.bharatpe.in',
            'Referer' => 'https://business.bharatpe.in/',
            'User-Agent' => self::UA,
        ]);
        $response = $method === 'GET'
            ? $pending->get(self::ENTERPRISE.$path, $body ?? [])
            : $pending->post(self::ENTERPRISE.$path, $body ?? []);
        if ($response->failed()) {
            throw ValidationException::withMessages(['token' => 'BharatPe rejected the access token.']);
        }
        $json = $this->json($response, 'BharatPe returned an unreadable response.');
        if (($json['success'] ?? true) === false) {
            throw ValidationException::withMessages(['token' => $this->errorMessage($json, 'BharatPe rejected the access token.')]);
        }

        return is_array($json['data'] ?? null) ? $json['data'] : $json;
    }

    private function tesseractHeaders(array $credentials): array
    {
        $headers = [
            'token' => (string) $credentials['token'],
            'Authorization' => (string) $credentials['token'],
            'Accept' => 'application/json',
            'Origin' => 'https://business.bharatpe.in',
            'Referer' => 'https://business.bharatpe.in/',
            'User-Agent' => self::UA,
        ];
        if (! empty($credentials['cookie'])) {
            $headers['Cookie'] = (string) $credentials['cookie'];
        }

        return $headers;
    }

    private function normalizeListing(array $listing, array $fallback): array
    {
        $rows = data_get($listing, 'data.transactions')
            ?? data_get($listing, 'data.transactionList')
            ?? data_get($listing, 'transactions')
            ?? data_get($listing, 'data');
        if (! is_array($rows) || $rows === []) {
            return $fallback !== [] ? $fallback : $listing;
        }
        if (array_is_list($rows) === false) {
            $rows = data_get($rows, 'transactions', []);
        }
        $ok = ($listing['status'] ?? null) === true
            || ($listing['success'] ?? null) === true
            || in_array((string) ($listing['status'] ?? ''), ['SUCCESS', '200'], true)
            || ($listing['message'] ?? '') === 'SUCCESS';

        return [
            'status' => $ok || $rows !== [],
            'message' => 'SUCCESS',
            'data' => ['transactions' => is_array($rows) ? $rows : []],
        ];
    }

    private function json(Response $response, string $fallback): array
    {
        $json = $response->json();
        if (! is_array($json)) {
            throw ValidationException::withMessages(['token' => $fallback]);
        }

        return $json;
    }

    private function errorMessage(array $json, string $fallback): string
    {
        $message = trim((string) (
            data_get($json, 'error.msg')
            ?: data_get($json, 'message')
            ?: data_get($json, 'error.message')
            ?: ''
        ));

        return $message !== '' ? $message : $fallback;
    }
}
