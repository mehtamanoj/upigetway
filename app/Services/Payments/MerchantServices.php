<?php
namespace App\Services\Payments;

use App\Models\GatewayConnection;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class MerchantServices
{
    public function bharatpe(array $credentials): array
    {
        return app(BharatPeService::class)->transactions($credentials);
    }

    public function mobikwik(array $credentials): array
    {
        return Http::timeout(25)->connectTimeout(8)->withHeaders(['authorization' => $credentials['Authorization'], 'origin' => 'https://www.mobikwik.com', 'referer' => 'https://www.mobikwik.com/', 'accept' => 'application/json'])
            ->get('https://webapi.mobikwik.com/p/wallet/history/v2')->throw()->json() ?? [];
    }

    public function sbi(string $action, array $data): array
    {
        return Http::timeout(25)->connectTimeout(8)->withUserAgent('okhttp/3.12.13')->post('https://merchantapp.hitachi-payments.com/YMAVOLBP/MercMobAppResAPI/RestService.svc/'.$action, $data)->throw()->json() ?? [];
    }

    public function sbiLogin(string $username, string $password): array
    {
        $validation = $this->sbi('UserValidation', ['UserID' => $username, 'UUID' => $username, 'version' => '2.3.32', 'lang' => 'en']);
        if (empty($validation['Result'][0]['ExistingUser'])) throw ValidationException::withMessages(['username' => 'SBI merchant account was not found.']);
        $result = $this->sbi('Login', ['username' => $username, 'password' => $password.'|LOGIN', 'UUID' => $username, 'mpin' => '', 'guid' => '', 'IPAddress' => '', 'MobileInfo' => 'Version.release : 11, Brand : Xiaomi, Model : Redmi 7, App Version: 2.3.32', 'version' => '2.3.32', 'lang' => 'en']);
        $row = $result['Result'][0] ?? [];
        if (empty($row['GUID']) || empty($row['FinalTID']) || empty($row['MID']) || ($row['bqr'] ?? 0) <= 0) throw ValidationException::withMessages(['password' => 'SBI login failed or QR is unavailable.']);
        return ['credentials' => ['username' => $username, 'session' => $row['GUID'], 'terminal' => $row['FinalTID'], 'merchant' => $row['MercID'] ?? $row['MID']], 'upi_id' => 'SBIPMOPAD.'.$row['MID'].'-'.$row['FinalTID'].'@SBIPAY'];
    }

    public function verifyConnection(string $provider, array $data): array
    {
        $credentials = match ($provider) {
            'paytm' => app(PaytmBusinessService::class)->connect(['cookie' => $data['cookie']])['credentials'],
            'bharatpe' => app(BharatPeService::class)->connect($data)['credentials'],
            'googlepay' => ['merchantId' => $data['merchantId'] ?? '', 'cookie' => $data['cookie'] ?? ''],
            'mobikwik' => ['Authorization' => $data['Authorization']],
            default => [],
        };
        if ($provider === 'mobikwik' && empty($this->mobikwik($credentials)['success'])) throw ValidationException::withMessages(['Authorization' => 'MobiKwik rejected the authorization.']);
        return $credentials;
    }
}
