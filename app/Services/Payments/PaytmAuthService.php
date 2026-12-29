<?php

namespace App\Services\Payments;

use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Cookie\SetCookie;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PaytmAuthService
{
    private const CLIENT_ID = 'paytm-unified-merchant-panel';
    private const BASIC_AUTH = 'Basic cGF5dG0tdW5pZmllZC1tZXJjaGFudC1wYW5lbDpjYjk5Zjg5Zi0yNGUyLTQ0M2ItOTY2Zi1mNmJhNjZjOTA2MGI=';
    private const REDIRECT_URI = 'https://dashboard.paytm.com/auth';
    private const ACCOUNTS = 'https://accounts.paytm.com';

    /** Start password login. Returns either completed cookie session or OTP challenge. */
    public function loginWithPassword(string $phone, string $password): array
    {
        $phone = preg_replace('/\D+/', '', $phone) ?: '';
        if (strlen($phone) !== 10) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid 10-digit Paytm Business mobile number.']);
        }
        if (trim($password) === '') {
            throw ValidationException::withMessages(['password' => 'Enter the Paytm Business password.']);
        }

        $jar = new CookieJar;
        $init = $this->authorizeInit($jar);
        if (! empty($init['redirectUrl']) && ($init['csrf'] ?? '') === '') {
            return ['done' => true, 'cookie' => $this->exchangeAuthCode($jar, (string) $init['redirectUrl'])];
        }
        $csrf = (string) ($init['csrf'] ?? '');
        $json = $this->accountsPost($jar, '/um/authorize/proceed', [
            'userName' => $phone,
            'password' => $password,
            'clientId' => self::CLIENT_ID,
            'csrfToken' => $csrf,
        ]);

        if ($this->isSuccess($json) && ! empty($json['redirectUrl'])) {
            return ['done' => true, 'cookie' => $this->exchangeAuthCode($jar, (string) $json['redirectUrl'])];
        }

        $state = (string) ($json['stateCode'] ?? $json['state'] ?? data_get($json, 'data.stateCode') ?? '');
        if ($state !== '' || ! empty($json['otpTarget']) || ! empty($json['maskedPhone'])) {
            // #region agent log
            $this->debugLog('B', 'PaytmAuthService.php:otpChallenge', 'password proceed returned OTP challenge', [
                'responseKeys' => array_keys($json),
                'status' => $json['status'] ?? null,
                'responseCode' => $json['responseCode'] ?? null,
                'message' => $json['message'] ?? null,
                'hasStateCode' => isset($json['stateCode']) || data_get($json, 'data.stateCode'),
                'hasState' => isset($json['state']),
                'usedCsrfFallback' => $state === '',
                'hasOtpTarget' => ! empty($json['otpTarget']),
                'hasMaskedPhone' => ! empty($json['maskedPhone']),
                'csrfLen' => strlen($csrf),
                'stateLen' => strlen($state !== '' ? $state : $csrf),
                'cookieNames' => $this->cookieNames($jar),
            ], 'post-fix');
            // #endregion
            return [
                'done' => false,
                'phone' => $phone,
                'csrf' => $csrf,
                'state' => $state !== '' ? $state : $csrf,
                'jar' => $jar->toArray(),
                'cookies' => $this->exportJar($jar),
                'otp_hint' => (string) ($json['maskedPhone'] ?? $json['otpTarget'] ?? ''),
                'message' => (string) ($json['message'] ?? 'Enter the OTP sent by Paytm.'),
                'otp_started_at' => (int) round(microtime(true) * 1000),
            ];
        }

        throw ValidationException::withMessages([
            'password' => (string) ($json['message'] ?? 'Paytm login failed.'),
        ]);
    }

    public function verifyOtp(array $pending, string $otp): string
    {
        $otp = preg_replace('/\D+/', '', $otp) ?: '';
        if (strlen($otp) < 4) {
            throw ValidationException::withMessages(['otp' => 'Enter the Paytm OTP.']);
        }

        $jar = ! empty($pending['jar']) && is_array($pending['jar'])
            ? $this->importJarArray($pending['jar'])
            : $this->importJar((string) ($pending['cookies'] ?? ''));

        $state = (string) ($pending['state'] ?? '');
        $csrf = (string) ($pending['csrf'] ?? '');

        // #region agent log
        $this->debugLog('C', 'PaytmAuthService.php:verifyOtp:entry', 'OTP verify starting', [
            'pendingKeys' => array_keys($pending),
            'otpLen' => strlen($otp),
            'stateLen' => strlen($state),
            'csrfLen' => strlen($csrf),
            'hasJarArray' => ! empty($pending['jar']),
            'restoredCookieNames' => $this->cookieNames($jar),
            'phoneLen' => strlen((string) ($pending['phone'] ?? '')),
        ], 'post-fix');
        // #endregion

        // Paytm password-login OTP uses only LOGIN_VERIFY. Extra fallbacks returned 434 Bad Request
        // and overwrote the real error (407 Invalid OTP entered).
        $payload = [
            'otp' => $otp,
            'state' => $state,
            'csrfToken' => $csrf,
        ];
        $result = $this->accountsPostDetailed($jar, '/login/validate/otp', $payload);
        $json = $result['json'];
        // Paytm LOGIN_VERIFY success uses redirectUri (oauth SDK); proceed uses redirectUrl.
        $redirect = (string) (
            $json['redirectUri']
            ?? $json['redirectUrl']
            ?? data_get($json, 'data.redirectUri')
            ?? data_get($json, 'data.redirectUrl')
            ?? ''
        );
        // #region agent log
        $this->debugLog('E', 'PaytmAuthService.php:verifyOtp:attempt', 'OTP attempt result', [
            'index' => 0,
            'path' => '/login/validate/otp',
            'payloadKeys' => array_keys($payload),
            'http' => $result['http'],
            'jsonKeys' => array_keys($json),
            'status' => $json['status'] ?? null,
            'responseCode' => $json['responseCode'] ?? null,
            'message' => $json['message'] ?? null,
            'hasRedirectUrl' => ! empty($json['redirectUrl'] ?? data_get($json, 'data.redirectUrl')),
            'hasRedirectUri' => ! empty($json['redirectUri'] ?? data_get($json, 'data.redirectUri')),
            'redirectHost' => $redirect !== '' ? (parse_url($redirect, PHP_URL_HOST) ?: 'none') : null,
            'isConsentRequired' => $json['isConsentRequired'] ?? null,
            'bodyPreview' => $result['bodyPreview'] ?? null,
            'elapsedMsSinceChallenge' => isset($pending['otp_started_at']) ? (int) round(microtime(true) * 1000) - (int) $pending['otp_started_at'] : null,
        ], 'post-fix');
        // #endregion

        // SDK: anything non-FAILURE with a redirect URI is login success.
        if ($redirect !== '' && strtoupper((string) ($json['status'] ?? 'SUCCESS')) !== 'FAILURE') {
            // #region agent log
            $this->debugLog('E', 'PaytmAuthService.php:verifyOtp:success', 'OTP accepted, exchanging auth code', [
                'redirectHost' => parse_url($redirect, PHP_URL_HOST) ?: 'none',
                'hasQueryCode' => str_contains($redirect, 'code='),
            ], 'post-fix');
            // #endregion
            return $this->exchangeAuthCode($jar, $redirect);
        }

        $code = (string) ($json['responseCode'] ?? '');
        $message = (string) ($json['message'] ?? 'Paytm rejected the OTP.');
        if ($code === '513') {
            $message = 'OTP session expired. Go back and login with password again for a new OTP.';
        } elseif ($code === '407') {
            $message = 'Invalid OTP entered. Check the SMS and try again quickly (OTP expires fast).';
        }
        throw ValidationException::withMessages(['otp' => $message]);
    }

    private function authorizeInit(CookieJar $jar): array
    {
        $json = $this->accountsPost($jar, '/um/authorize/init', [
            'clientId' => self::CLIENT_ID,
            'redirectUri' => self::REDIRECT_URI,
        ]);
        $redirect = (string) ($json['data']['redirectUrl'] ?? '');
        $csrf = (string) ($json['data']['authState'] ?? $json['authState'] ?? $json['csrfToken'] ?? '');
        if ($redirect !== '' && $csrf === '') {
            return ['csrf' => '', 'redirectUrl' => $redirect];
        }
        if ($csrf === '') {
            throw ValidationException::withMessages(['password' => 'Paytm login could not start (missing CSRF). Try again.']);
        }

        return ['csrf' => $csrf, 'redirectUrl' => $redirect];
    }

    private function exchangeAuthCode(CookieJar $jar, string $redirectUrl): string
    {
        if ($redirectUrl === '') {
            throw ValidationException::withMessages(['otp' => 'Paytm did not return an auth redirect.']);
        }

        $headers = $this->browserHeaders() + [
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Referer' => self::ACCOUNTS.'/oauth-js-sdk/index.html',
            'Upgrade-Insecure-Requests' => '1',
        ];

        $response = Http::withOptions([
            'cookies' => $jar,
            'allow_redirects' => [
                'max' => 10,
                'track_redirects' => true,
                'referer' => true,
            ],
            'http_errors' => false,
        ])
            ->timeout(30)
            ->connectTimeout(10)
            ->withHeaders($headers)
            ->get($redirectUrl);

        $redirectHistory = $response->header('X-Guzzle-Redirect-History') ?: [];
        if (! is_array($redirectHistory)) {
            $redirectHistory = array_filter(array_map('trim', explode(',', (string) $redirectHistory)));
        }
        $historyHosts = [];
        foreach ($redirectHistory as $url) {
            $historyHosts[] = (parse_url((string) $url, PHP_URL_HOST) ?: '').(parse_url((string) $url, PHP_URL_PATH) ?: '');
        }

        // #region agent log
        $this->debugLog('F', 'PaytmAuthService.php:exchangeAuthCode:auth', 'dashboard auth redirect response', [
            'http' => $response->status(),
            'effectiveHost' => parse_url((string) $response->effectiveUri(), PHP_URL_HOST),
            'effectivePath' => parse_url((string) $response->effectiveUri(), PHP_URL_PATH),
            'redirectHops' => count($historyHosts),
            'redirectPaths' => array_slice($historyHosts, 0, 8),
            'cookieNamesAfterAuth' => $this->cookieNames($jar),
            'setCookieHeaderCount' => count($response->headers()['Set-Cookie'] ?? $response->headers()['set-cookie'] ?? []),
            'bodyLen' => strlen((string) $response->body()),
            'bodyTitle' => $this->htmlTitle((string) $response->body()),
            'hasXsrf' => $this->jarHas($jar, 'XSRF-TOKEN'),
            'hasSession' => $this->jarHas($jar, 'SESSION') || $this->jarHas($jar, 'UMP_SESSION'),
        ], 'post-fix');
        // #endregion

        $home = Http::withOptions([
            'cookies' => $jar,
            'allow_redirects' => true,
            'http_errors' => false,
        ])
            ->timeout(20)
            ->connectTimeout(8)
            ->withHeaders($headers + ['Referer' => 'https://dashboard.paytm.com/'])
            ->get('https://dashboard.paytm.com/next/home');

        // #region agent log
        $this->debugLog('F', 'PaytmAuthService.php:exchangeAuthCode:home', 'dashboard home after auth', [
            'http' => $home->status(),
            'cookieNamesAfterHome' => $this->cookieNames($jar),
            'hasXsrf' => $this->jarHas($jar, 'XSRF-TOKEN'),
            'hasSession' => $this->jarHas($jar, 'SESSION') || $this->jarHas($jar, 'UMP_SESSION'),
            'bodyTitle' => $this->htmlTitle((string) $home->body()),
        ], 'post-fix');
        // #endregion

        $cookie = $this->exportJar($jar);
        if (! $this->jarHas($jar, 'XSRF-TOKEN') || (! $this->jarHas($jar, 'SESSION') && ! $this->jarHas($jar, 'UMP_SESSION'))) {
            throw ValidationException::withMessages([
                'otp' => 'Paytm OTP was accepted but dashboard session cookies were missing (HTTP '.$response->status().'). Try again or use Cookie connect.',
            ]);
        }

        return $cookie;
    }

    private function jarHas(CookieJar $jar, string $name): bool
    {
        foreach ($jar->toArray() as $cookie) {
            if (($cookie['Name'] ?? '') === $name && ($cookie['Value'] ?? '') !== '') {
                return true;
            }
        }

        return false;
    }

    private function htmlTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            return substr(trim(html_entity_decode(strip_tags($m[1]))), 0, 80);
        }

        return null;
    }

    private function accountsPost(CookieJar $jar, string $path, array $body): array
    {
        return $this->accountsPostDetailed($jar, $path, $body)['json'];
    }

    private function accountsPostDetailed(CookieJar $jar, string $path, array $body): array
    {
        $response = Http::withOptions(['cookies' => $jar])
            ->asJson()
            ->timeout(30)
            ->connectTimeout(10)
            ->withHeaders($this->browserHeaders() + [
                'Authorization' => self::BASIC_AUTH,
                'Accept' => 'application/json',
                'Origin' => self::ACCOUNTS,
                'Referer' => self::ACCOUNTS.'/oauth-js-sdk/index.html',
            ])
            ->post(self::ACCOUNTS.$path, $body);

        $raw = (string) $response->body();
        $json = $response->json();
        if (! is_array($json)) {
            // #region agent log
            $this->debugLog('D', 'PaytmAuthService.php:accountsPost', 'non-json accounts response', [
                'path' => $path,
                'http' => $response->status(),
                'bodyLen' => strlen($raw),
                'bodyPreview' => substr($raw, 0, 180),
            ], 'post-fix');
            // #endregion
            throw ValidationException::withMessages(['password' => 'Paytm returned an unreadable login response.']);
        }

        // Sanitize preview: strip long token-like query values
        $preview = preg_replace('/([?&](?:code|state|otp)=)[^&\s"]+/i', '$1***', substr($raw, 0, 240));

        return ['http' => $response->status(), 'json' => $json, 'bodyPreview' => $preview];
    }

    private function cookieNames(CookieJar $jar): array
    {
        $names = [];
        foreach ($jar->toArray() as $cookie) {
            $name = (string) ($cookie['Name'] ?? '');
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    private function debugLog(string $hypothesisId, string $location, string $message, array $data = [], string $runId = 'post-fix'): void
    {
        $line = json_encode([
            'sessionId' => '02498a',
            'runId' => $runId,
            'hypothesisId' => $hypothesisId,
            'location' => $location,
            'message' => $message,
            'data' => $data,
            'timestamp' => (int) round(microtime(true) * 1000),
        ], JSON_UNESCAPED_SLASHES);
        @file_put_contents(base_path('../debug-02498a.log'), $line.PHP_EOL, FILE_APPEND);
        @file_put_contents(base_path('debug-02498a.log'), $line.PHP_EOL, FILE_APPEND);
    }

    private function isSuccess(array $json): bool
    {
        return strtoupper((string) ($json['status'] ?? '')) === 'SUCCESS'
            || (string) ($json['responseCode'] ?? '') === 'BE1400001'
            || (string) ($json['responseCode'] ?? '') === '01';
    }

    private function browserHeaders(): array
    {
        return [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36',
            'Accept-Language' => 'en-US,en;q=0.9',
        ];
    }

    private function exportJar(CookieJar $jar): string
    {
        $parts = [];
        foreach ($jar->toArray() as $cookie) {
            $name = (string) ($cookie['Name'] ?? '');
            if ($name === '') {
                continue;
            }
            $value = (string) ($cookie['Value'] ?? '');
            // Keep a filled SESSION / XSRF if a later empty cookie with the same name appears.
            if ($value === '' && isset($parts[$name])) {
                continue;
            }
            $parts[$name] = $name.'='.$value;
        }

        return implode('; ', array_values($parts));
    }

    private function importJar(string $cookieHeader): CookieJar
    {
        $jar = new CookieJar;
        foreach (explode(';', $cookieHeader) as $part) {
            $part = trim($part);
            if ($part === '' || ! str_contains($part, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $part, 2);
            $jar->setCookie(new SetCookie([
                'Name' => trim($name),
                'Value' => trim($value),
                'Domain' => '.paytm.com',
                'Path' => '/',
                'Secure' => true,
            ]));
        }

        return $jar;
    }

    private function importJarArray(array $cookies): CookieJar
    {
        $jar = new CookieJar;
        foreach ($cookies as $cookie) {
            if (! is_array($cookie) || empty($cookie['Name'])) {
                continue;
            }
            $jar->setCookie(new SetCookie($cookie));
        }

        return $jar;
    }
}
