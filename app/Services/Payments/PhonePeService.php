<?php
namespace App\Services\Payments;

use App\Models\GatewayConnection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhonePeService
{
    // Same algorithm as phnpe/checksum_my.php and checksumop.php, without nested global functions.
    public function checksum(string $data, ?string $deviceId = null, ?int $timestamp = null): string
    {
        $deviceId ??= (string) Str::uuid();
        $seed = '1lgVNAAtWyq06UfYjM/UBnJ5ZSA=';
        $mixed = $seed[0];
        for ($i = 0; $i < 15; $i++) $mixed .= $deviceId[$i].$seed[$i + 1];
        $mixed .= $deviceId[15];
        $key = hash('sha1', $mixed, true);
        $payload = ($timestamp ?? (int) floor(microtime(true) * 1000)).'###'.base64_encode(hash('sha256', $data, true));
        $encrypted = base64_encode(openssl_encrypt($payload, 'AES-128-ECB', $key, OPENSSL_RAW_DATA));
        return base64_encode(substr($deviceId, 0, 4).substr($encrypted, 0, 4).substr($deviceId, 4, 4).substr($encrypted, 4, 4).substr($deviceId, 8, 4).substr($encrypted, 8, 4).substr($deviceId, 12, 4).substr($encrypted, 12));
    }

    public function request(string $path, ?array $data, array $device, array $headers = []): array
    {
        $body = $data === null ? '' : json_encode($data ?: (object) [], JSON_UNESCAPED_SLASHES);
        $client = Http::timeout(25)->connectTimeout(8)->withHeaders($headers + [
            'x-app-id' => 'bd309814ea4c45078b9b25bd52a576de', 'x-merchant-id' => 'PHONEPEBUSINESS',
            'x-source-type' => 'PB_APP', 'x-source-platform' => 'ANDROID', 'x-source-locale' => 'en',
            'x-source-version' => '1290004046', 'x-app-version' => '0.4.46', 'user-agent' => 'okhttp/3.12.13',
            'fingerprint' => $device['fingerprint'], 'x-device-fingerprint' => $device['device'],
            'x-request-sdk-checksum' => $this->checksum($path.$body), 'x-farm-request-id' => (string) Str::uuid(),
        ]);
        $response = $data === null ? $client->get('https://business-api.phonepe.com'.$path) : $client->withBody($body, 'application/json')->post('https://business-api.phonepe.com'.$path);
        $result = $response->throw()->json();
        if (! is_array($result)) throw ValidationException::withMessages(['service' => 'PhonePe returned an unreadable response.']);
        return $result;
    }

    public function sendOtp(string $phone): array
    {
        $device = ['phone' => $phone, 'device' => bin2hex(random_bytes(8)).'c2RtNjM2-cWNvbQ-', 'fingerprint' => bin2hex(random_bytes(16)).'.'.bin2hex(random_bytes(16)).'.Xiaomi.'.bin2hex(random_bytes(32))];
        $response = $this->request('/apis/merchant-insights/v3/auth/sendOtp', ['type' => 'OTP', 'phoneNumber' => $phone, 'deviceFingerprint' => $device['device']], $device);
        if (empty($response['token'])) throw ValidationException::withMessages(['phone' => 'PhonePe could not send the OTP.']);
        return $device + ['otp_token' => $response['token']];
    }

    public function verifyOtp(array $pending, string $otp): array
    {
        $parts = explode('.', $pending['fingerprint']);
        $context = ['device' => [
            'identifier' => ['macAddress' => '00:00:00:00:00:00', 'fact1' => '', 'fact2' => substr($pending['device'], 0, 16), 'fact3' => 'NA', 'gd' => ['g1' => $parts[3]], 'omid' => 'Xiaomi', 'osid' => $parts[0], 'pid' => 'NA', 'xdhp' => $parts[1]],
            'location' => ['latitude' => 0, 'longitude' => 0, 'confidence' => 0, 'locs' => -1],
            'network' => ['ipv4' => request()->ip(), 'ipv6' => 'NA', 'bssid' => 'NA', 'ssid' => '<unknown ssid>', 'essid' => 'NA', 'ipm' => 1],
            'cellularNetwork' => ['dualSim' => false, 'towers' => []],
            'security' => ['as' => false, 'emulated' => false, 'rooted' => false, 'safetyNetScore' => 0.5, 'dsec' => 1, 'emuChk' => false, 'rck' => ['a' => false, 'b' => ''], 'macct' => (object) []],
            'software' => ['os' => ['name' => 'Android', 'version' => '30', 'manu' => 'Xiaomi', 'model' => 'Xiaomi', 'buildTime' => (string) now()->getTimestampMs()]],
            'call' => ['cs' => 0, 'lcs' => '0,', 'vcs' => 0], 'ui' => ['doa' => 0, 'doaN' => []],
        ]];
        $result = $this->request('/apis/merchant-insights/v3/auth/login', ['type' => 'OTP', 'clientContext' => json_encode($context), 'deviceFingerprint' => $pending['device'], 'otp' => $otp, 'token' => $pending['otp_token'], 'phoneNumber' => $pending['phone']], $pending);
        if (empty($result['token']) || empty($result['refreshToken'])) throw ValidationException::withMessages(['otp' => 'PhonePe rejected the OTP.']);
        $credentials = $pending + ['token' => $result['token'], 'refreshToken' => $result['refreshToken']];
        $credentials = $this->refresh($credentials);
        $groups = $this->request('/apis/merchant-insights/v1/user/merchant/groupInfoList', null, $credentials, ['authorization' => 'Bearer '.$credentials['token']]);
        unset($credentials['otp_token']);
        return ['credentials' => $credentials, 'groups' => $groups];
    }

    public function refresh(array $credentials): array
    {
        $result = $this->request('/apis/merchant-insights/v1/auth/refresh', [], $credentials, ['x-refresh-token' => $credentials['refreshToken'], 'x-auth-token' => $credentials['token']]);
        if (empty($result['token']) || empty($result['refreshToken'])) throw ValidationException::withMessages(['service' => 'PhonePe session expired. Reconnect the service.']);
        return array_replace($credentials, ['token' => $result['token'], 'refreshToken' => $result['refreshToken']]);
    }

    public function selectStore(array $credentials, array $store): array
    {
        $result = $this->request('/apis/merchant-insights/v1/user/updateSession', ['userGroupId' => $store['userGroupNamespace']['groupId']], $credentials, ['authorization' => 'Bearer '.$credentials['token']]);
        if (empty($result['token'])) throw ValidationException::withMessages(['service' => 'PhonePe could not select this store.']);
        return array_replace($credentials, ['token' => $result['token'], 'refreshToken' => $result['refreshToken'], 'groupValue' => $result['groupValue'] ?? $store['userGroupNamespace']['groupValue'], 'store' => $store]);
    }

    public function transactions(GatewayConnection $gateway): array
    {
        $c = $this->refresh($gateway->credentials);
        $gateway->update(['credentials' => $c]);
        return $this->request('/apis/merchant-insights/v3/transactions/list', ['transactionType' => 'FORWARD', 'filters' => ['status' => ['COMPLETED'], 'merchantIds' => [$c['groupValue']], 'storeIds' => []], 'from' => now()->subDays(2)->getTimestampMs(), 'to' => now()->getTimestampMs(), 'offset' => 0, 'size' => 100], $c, ['authorization' => 'Bearer '.$c['token']]);
    }
}
