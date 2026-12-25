<?php
namespace App\Services\Payments;

use App\Models\GatewayConnection;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class HdfcService
{
    // The request envelope and public key are retained from HDFCSoft/config.php.
    public function request(string $path, array $payload, array $headers = []): array
    {
        $key = random_bytes(16);
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt(json_encode($payload ?: (object) []), 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if (! openssl_public_encrypt($key, $wrapped, file_get_contents(resource_path('keys/hdfc-public.key')), OPENSSL_PKCS1_OAEP_PADDING)) {
            throw ValidationException::withMessages(['service' => 'HDFC public key could not be loaded.']);
        }
        $body = Http::timeout(25)->connectTimeout(8)->withHeaders($headers + ['user-agent' => 'okhttp/4.9.1', 'motoken' => ''])
            ->post('https://hdfcmmp.mintoak.com/'.$path, ['KEY' => base64_encode($wrapped), 'IV' => base64_encode($iv), 'PAYLOAD' => base64_encode($encrypted.$tag)])
            ->throw()->body();
        $bytes = base64_decode($body, true);
        $plain = $bytes && strlen($bytes) > 16 ? openssl_decrypt(substr($bytes, 0, -16), 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $iv, substr($bytes, -16)) : false;
        $data = $plain ? json_decode($plain, true) : null;
        if (! is_array($data)) throw ValidationException::withMessages(['service' => 'HDFC returned an unreadable response.']);
        return $data;
    }

    public function sendOtp(string $phone): array
    {
        $device = bin2hex(random_bytes(8));
        $data = $this->request('OneAppAuth/v3/ValidateUser', ['loginId' => $phone, 'appVersion' => '7.0.0', 'devicePlatform' => 'android'], ['deviceid' => $device]);
        if (empty($data['sessionId'])) throw ValidationException::withMessages(['phone' => 'HDFC could not start the OTP session.']);
        return ['phone' => $phone, 'session' => $data['sessionId'], 'device' => $device];
    }

    public function verifyOtp(array $pending, string $otp, string $pin): array
    {
        $verified = $this->request('OneAppAuth/VerifyOTP', ['loginId' => $pending['phone'], 'otp' => $otp], ['sessionid' => $pending['session']]);
        if (strtolower($verified['status'] ?? '') !== 'success') throw ValidationException::withMessages(['otp' => 'HDFC rejected the OTP.']);
        $session = $this->request('OneAppAuth/v3/ValidateUser', ['loginId' => $pending['phone'], 'appVersion' => '7.0.0', 'devicePlatform' => 'android'], ['deviceid' => $pending['device']]);
        $pending['session'] = $session['sessionId'] ?? '';
        $login = $this->request('OneAppAuth/VerifyPin', ['loginId' => $pending['phone'], 'authType' => 'mPin', 'mPin' => $pin, 'fcmToken' => '', 'appInstanceId' => '', 'simID' => ''], ['sessionid' => $pending['session']]);
        if (strtolower($login['status'] ?? '') !== 'success') throw ValidationException::withMessages(['pin' => 'HDFC rejected the PIN.']);
        $info = $this->request('HDFC360/user-terminal-info', [], ['sessionid' => $pending['session']]);
        $terminal = array_key_first($info['terminalInfo'][0] ?? []);
        if (! $terminal) throw ValidationException::withMessages(['service' => 'HDFC returned no merchant terminal.']);
        return $pending + ['terminal' => (string) $terminal, 'pin' => $pin];
    }

    public function transactions(GatewayConnection $gateway): array
    {
        $c = $gateway->credentials;
        return $this->request('HDFC360/OneApp/V2/merchant-txn-detail', ['tidList' => [$c['terminal']], 'type' => 'terminal', 'txnsType' => 'SaleSuccess', 'startDate' => today()->subDays(2)->toDateString(), 'endDate' => today()->toDateString(), 'serviceType' => 'miniStatement', 'count' => '100'], ['sessionid' => $c['session']]);
    }

    public function qr(Order $order): string
    {
        $c = $order->gateway->credentials;
        $data = Http::timeout(25)->connectTimeout(8)->post(config('payments.hdfc_qr_url'), [
            'session_id' => $c['session'], 'tid_list' => $c['terminal'], 'amount' => $order->amount,
            'description' => $order->description, 'customer_number' => $order->customer_mobile, 'apptxn_id' => $order->HDFC_TXNID,
        ])->throw()->json();
        $qr = $data['qr_code'] ?? '';
        if (! is_string($qr) || $qr === '') throw ValidationException::withMessages(['service' => 'HDFC could not generate the payment QR.']);
        return $qr;
    }

    public function collect(Order $order, string $vpa): array
    {
        $c = $order->gateway->credentials;
        return $this->request('HDFC/OneApp/UPICollect', ['terminalId' => $c['terminal'], 'amount' => $order->amount, 'description' => $order->description, 'customerMobileNumber' => $order->customer_mobile, 'appTxnid' => $order->HDFC_TXNID, 'pgId' => 1, 'redemptionId' => [], 'payerVpa' => $vpa], ['sessionid' => $c['session']]);
    }
}
