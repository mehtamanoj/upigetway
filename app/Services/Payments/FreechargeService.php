<?php
namespace App\Services\Payments;

use App\Models\GatewayConnection;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FreechargeService
{
    // Same miniapi.in/api/fc endpoints used by auth/send_freechargeotp.php and auth/freecharge_verify.php.
    public function request(string $action, array $data): array
    {
        $url = rtrim(config('payments.freecharge_url'), '/').'/'.$action;

        try {
            $response = Http::asForm()
                ->withHeaders([
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'Accept' => 'application/json',
                ])
                ->timeout(30)
                ->connectTimeout(15)
                ->post($url, $data);
        } catch (\Throwable $e) {
            Log::warning('Freecharge request failed', ['url' => $url, 'error' => $e->getMessage()]);
            throw ValidationException::withMessages(['service' => 'Unable to reach the Freecharge API.']);
        }

        $body = trim((string) $response->body());
        $result = json_decode($body, true);

        if (! is_array($result)) {
            Log::warning('Freecharge returned non-JSON', [
                'url' => $url,
                'status' => $response->status(),
                'body' => substr($body, 0, 500),
            ]);

            if ($response->status() === 404) {
                throw ValidationException::withMessages([
                    'service' => 'Freecharge API URL is not available (HTTP 404). Set FREECHARGE_API_URL in .env to a working base URL.',
                ]);
            }

            throw ValidationException::withMessages([
                'service' => 'Freecharge returned an unreadable response (HTTP '.$response->status().').',
            ]);
        }

        return $result;
    }

    public function sendOtp(string $phone): array
    {
        $data = $this->request('send-otp', ['no' => $phone]);
        if (($data['status'] ?? '') !== 'success' || empty($data['otpId'])) {
            throw ValidationException::withMessages(['phone' => $data['msg'] ?? 'Freecharge could not send the OTP.']);
        }

        return ['phone' => $phone, 'otpId' => trim((string) $data['otpId'])];
    }

    public function verifyOtp(array $pending, string $otp): array
    {
        $data = $this->request('verify-otp', [
            'otp' => $otp,
            'otpid' => $pending['otpId'],
        ]);
        if (($data['status'] ?? '') !== 'success' || empty($data['cookies'])) {
            throw ValidationException::withMessages(['otp' => $data['errorMessage'] ?? 'Freecharge rejected the OTP.']);
        }

        $cookies = trim((string) $data['cookies']);
        $profile = $this->request('udetails', ['app_fc' => $cookies]);
        $upi = trim((string) ($profile['primary_vpa'] ?? ''));
        if ($upi === '') {
            throw ValidationException::withMessages(['service' => 'Freecharge returned no UPI ID.']);
        }

        return [
            'upi_id' => $upi,
            'credentials' => ['app_fc' => $cookies],
        ];
    }

    public function transactions(GatewayConnection $gateway, Order $order): array
    {
        $reference = $order->paytm_txn_ref ?: $order->byteTransactionId;

        return $this->request('trans', [
            'cookie' => $gateway->credentials['app_fc'] ?? '',
            'amount' => $order->amount,
            'OrderID' => $reference,
        ]);
    }
}
