<?php
namespace App\Http\Controllers;

use App\Models\GatewayConnection;
use App\Models\User;
use App\Services\Payments\BharatPeService;
use App\Services\Payments\FreechargeService;
use App\Services\Payments\HdfcService;
use App\Services\Payments\MerchantServices;
use App\Services\Payments\PaytmAuthService;
use App\Services\Payments\PaytmBusinessService;
use App\Services\Payments\PhonePeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentServiceController extends Controller
{
    public function index(Request $request)
    {
        $connections = $request->user()->gateways()->orderBy('provider')->orderBy('id')->get()
            ->each(fn (GatewayConnection $connection) => $connection->applyDefaultLimits());
        return view('services.index', ['connections' => $connections->groupBy('provider')]);
    }

    public function multi(Request $request)
    {
        $connections = $request->user()->gateways()->orderBy('id')->get()
            ->each(fn (GatewayConnection $connection) => $connection->applyDefaultLimits());

        return view('services.multi', compact('connections'));
    }

    public function create(Request $request, string $provider)
    {
        abort_unless(array_key_exists($provider, config('payments.providers')), 404);
        $reconnect = null;
        if ($request->filled('reconnect')) {
            $reconnect = $request->user()->gateways()
                ->whereKey($request->integer('reconnect'))
                ->where('provider', $provider)
                ->firstOrFail();
            $request->session()->put('service.reconnect', [
                'id' => $reconnect->id,
                'provider' => $provider,
            ]);
        } else {
            $request->session()->forget('service.reconnect');
        }
        $importToken = null;
        $helperUrl = null;
        $bookmarklet = null;
        if ($provider === 'paytm') {
            $importToken = Crypt::encryptString(json_encode([
                'user_id' => $request->user()->id,
                'exp' => now()->addMinutes(30)->timestamp,
            ]));
            $helperUrl = route('services.paytm.helper', ['t' => $importToken]);
            $bookmarklet = 'javascript:'.rawurlencode($this->paytmHelperJavascript($importToken));
        }

        return view('services.connect', compact('provider', 'importToken', 'helperUrl', 'bookmarklet', 'reconnect'));
    }

    /** Accept Cookie from bookmarklet / Chrome helper (token identifies the merchant; no CSRF). */
    public function importPaytmCookie(Request $request, PaytmBusinessService $paytmBusiness)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:4000'],
            'cookie' => ['required', 'string', 'max:20000'],
        ]);
        $user = $this->userFromImportToken($data['token']);
        $result = $paytmBusiness->connect(['cookie' => $data['cookie']], true);
        $result['upi_id'] = $result['upi_id'] ?: $this->savedPaytmUpi($user, $result['credentials']);
        if ($result['upi_id'] === '') {
            throw ValidationException::withMessages(['cookie' => 'Paytm did not return the merchant UPI ID. Use the Connect Paytm page to enter it manually.']);
        }
        $this->saveForUser($user, 'paytm', [
            'display_name' => $result['display_name'],
            'phone' => $result['phone'],
            'upi_id' => $result['upi_id'] ?? '',
        ], $result['credentials']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'redirect' => route('services.index')]);
        }

        return redirect()->route('services.index')->with('success', 'Paytm Auto Business connected automatically.');
    }

    /** Optional external script (prefer inline bookmarklet on the connect page — avoids mixed-content on http://localhost). */
    public function paytmHelperScript(Request $request)
    {
        $token = (string) $request->query('t', '');
        $this->userFromImportToken($token);

        return response($this->paytmHelperJavascript($token), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function paytmHelperJavascript(string $token): string
    {
        $actionJson = json_encode(route('services.paytm.import'), JSON_UNESCAPED_SLASHES);
        $tokenJson = json_encode($token, JSON_UNESCAPED_SLASHES);

        return <<<JS
(function () {
  if (!/(^|\\.)dashboard\\.paytm\\.com$/i.test(location.hostname)) {
    alert('Open this helper on dashboard.paytm.com after you are logged in.');
    return;
  }
  var cookie = document.cookie || '';
  if (!/XSRF-TOKEN=/i.test(cookie)) {
    alert('Browser JS cannot read HttpOnly SESSION. Install extensions/paytm-connect or paste Cookie from DevTools.');
    return;
  }
  var form = document.createElement('form');
  form.method = 'POST';
  form.action = {$actionJson};
  form.acceptCharset = 'UTF-8';
  function field(name, value) {
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    form.appendChild(input);
  }
  field('token', {$tokenJson});
  field('cookie', cookie);
  document.documentElement.appendChild(form);
  form.submit();
})();
JS;
    }

    public function connect(Request $request, string $provider, MerchantServices $services, HdfcService $hdfc, PhonePeService $phonepe, FreechargeService $freecharge, PaytmBusinessService $paytmBusiness, PaytmAuthService $paytmAuth, BharatPeService $bharatpe)
    {
        abort_unless(array_key_exists($provider, config('payments.providers')), 404);
        if ($provider === 'bharatpe') {
            $mode = (string) $request->input('mode', 'otp');
            if ($mode === 'token') {
                $input = $request->validate([
                    'token' => ['required', 'string', 'max:8000'],
                    'cookie' => ['nullable', 'string', 'max:20000'],
                    'merchantId' => ['nullable', 'string', 'max:80'],
                    'upi_id' => ['nullable', 'regex:/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+$/D', 'max:100'],
                ]);
                $result = $bharatpe->connect($input);
                $this->save($request, $provider, [
                    'display_name' => $result['display_name'],
                    'phone' => $result['phone'],
                    'upi_id' => $result['upi_id'],
                ], $result['credentials']);

                return redirect()->route('services.index')->with('success', $this->savedMessage($request, 'BharatPe Auto connected.', 'BharatPe session refreshed.'));
            }

            $login = $request->validate(['phone' => ['required', 'digits:10']]);
            $pending = $bharatpe->sendOtp($login['phone']);
            $request->session()->put('service.bharatpe', array_merge($pending, [
                'display_name' => '',
                'upi_id' => '',
                'expires_at' => now()->addMinutes(20)->timestamp,
            ]));

            return redirect()->route('services.otp', 'bharatpe')->with('success', 'Enter the OTP sent to BharatPe mobile '.$login['phone'].'.');
        }
        if ($provider === 'paytm') {
            $mode = (string) $request->input('mode', 'password');
            if ($mode === 'cookie') {
                $cookie = $request->validate(['cookie' => ['required', 'string', 'max:20000']])['cookie'];
            } else {
                $login = $request->validate([
                    'phone' => ['required', 'digits:10'],
                    'password' => ['required', 'string', 'max:100'],
                ]);
                $auth = $paytmAuth->loginWithPassword($login['phone'], $login['password']);
                if (! ($auth['done'] ?? false)) {
                    $request->session()->put('service.paytm', array_merge($auth, [
                        'display_name' => '',
                        'phone' => $login['phone'],
                        'upi_id' => '',
                        'expires_at' => now()->addMinutes(20)->timestamp,
                    ]));

                    return redirect()->route('services.otp', 'paytm')->with('success', $auth['message'] ?? 'Enter the OTP sent by Paytm.');
                }
                $cookie = (string) $auth['cookie'];
            }
            return $this->finishPaytm($request, $paytmBusiness, $cookie, $mode === 'cookie' ? null : $login['phone']);
        }
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'digits:10'],
            'upi_id' => ['nullable', 'regex:/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+$/D', 'max:100'],
        ]);
        $data['display_name'] = trim($data['display_name']);
        if (in_array($provider, ['hdfc', 'phonepe', 'freecharge'])) {
            if ($provider !== 'freecharge' && empty($data['upi_id'])) throw ValidationException::withMessages(['upi_id' => 'Enter the merchant UPI ID.']);
            $pending = match ($provider) {
                'hdfc' => $hdfc->sendOtp($data['phone']),
                'phonepe' => $phonepe->sendOtp($data['phone']),
                'freecharge' => $freecharge->sendOtp($data['phone']),
            };
            $request->session()->put('service.'.$provider, array_merge($pending, $data, ['expires_at' => now()->addMinutes(10)->timestamp]));
            return redirect()->route('services.otp', $provider);
        }
        if ($provider === 'sbi') {
            $login = $request->validate(['username' => ['required', 'string', 'max:100'], 'password' => ['required', 'string', 'max:255']]);
            $result = $services->sbiLogin($login['username'], $login['password']);
            $data['upi_id'] = $result['upi_id'];
            $credentials = $result['credentials'];
        } elseif ($provider === 'googlepay') {
            $extra = $request->validate([
                'merchantId' => ['nullable', 'string', 'max:80'],
                'cookie' => ['nullable', 'string', 'max:20000'],
            ]);
            $credentials = $services->verifyConnection($provider, $extra);
        } else {
            $fields = match ($provider) {
                'mobikwik' => ['Authorization'], default => [],
            };
            $rules = array_fill_keys($fields, ['required', 'string', 'max:10000']);
            $credentials = $services->verifyConnection($provider, $request->validate($rules));
        }
        if (empty($data['upi_id'])) throw ValidationException::withMessages(['upi_id' => 'Enter the merchant UPI ID.']);
        $this->save($request, $provider, $data, $credentials);
        return redirect()->route('services.index')->with('success', 'Payment service connected.');
    }

    public function otp(Request $request, string $provider)
    {
        $pending = $this->pending($request, $provider);
        if (! is_array($pending)) {
            return $pending;
        }

        $retry = ! empty($pending['verified_cookie']);
        $needsUpi = ! empty($pending['connected']);

        return view('services.otp', compact('provider', 'retry', 'needsUpi'));
    }

    private function pending(Request $request, string $provider): array|\Illuminate\Http\RedirectResponse
    {
        $pending = $request->session()->get('service.'.$provider);
        if (! is_array($pending) || ($pending['expires_at'] ?? 0) <= time()) {
            $request->session()->forget('service.'.$provider);
            $params = ['provider' => $provider];
            $reconnect = $request->session()->get('service.reconnect');
            if (is_array($reconnect) && ($reconnect['provider'] ?? '') === $provider && ! empty($reconnect['id'])) {
                $params['reconnect'] = $reconnect['id'];
            }

            return redirect()->route('services.create', $params)->withErrors([
                'phone' => 'Login session expired. Start the Paytm / BharatPe login again.',
            ]);
        }

        return $pending;
    }

    public function verify(Request $request, string $provider, HdfcService $hdfc, PhonePeService $phonepe, FreechargeService $freecharge, PaytmAuthService $paytmAuth, PaytmBusinessService $paytmBusiness, BharatPeService $bharatpe)
    {
        $pending = $this->pending($request, $provider);
        if (! is_array($pending)) {
            return $pending;
        }
        if ($provider === 'paytm' && ! empty($pending['connected'])) {
            $upi = $request->validate(['upi_id' => $this->paytmUpiRules()], $this->paytmUpiMessages())['upi_id'];
            $result = json_decode(Crypt::decryptString($pending['connected']), true);

            return $this->savePaytm($request, ['upi_id' => $upi] + $result);
        }
        // Paytm already accepted the OTP on an earlier submit; retry with that session.
        $paytmCookie = $provider === 'paytm' && ! empty($pending['verified_cookie'])
            ? Crypt::decryptString($pending['verified_cookie'])
            : null;
        $data = $paytmCookie !== null ? [] : $request->validate(['otp' => ['required', 'regex:/^\d{4,8}$/D'], 'pin' => [Rule::requiredIf($provider === 'hdfc'), 'nullable', 'regex:/^\d{4,6}$/D']]);
        if ($provider === 'bharatpe') {
            $auth = $bharatpe->verifyOtp($pending, $data['otp']);
            $result = $bharatpe->connect($auth);
            $this->save($request, 'bharatpe', [
                'display_name' => $result['display_name'],
                'phone' => $result['phone'] ?: ($pending['phone'] ?? null),
                'upi_id' => $result['upi_id'],
            ], $result['credentials']);
            $request->session()->forget('service.bharatpe');

            return redirect()->route('services.index')->with('success', $this->savedMessage($request, 'BharatPe Auto connected.', 'BharatPe session refreshed.'));
        }
        if ($provider === 'hdfc') $credentials = $hdfc->verifyOtp($pending, $data['otp'], $data['pin']);
        elseif ($provider === 'phonepe') {
            $result = $phonepe->verifyOtp($pending, $data['otp']);
            $request->session()->put('service.phonepe', array_merge($pending, $result));
            return redirect()->route('services.stores');
        } elseif ($provider === 'freecharge') {
            $result = $freecharge->verifyOtp($pending, $data['otp']);
            $pending['upi_id'] = $result['upi_id'];
            $credentials = $result['credentials'];
        } elseif ($provider === 'paytm') {
            $cookie = $paytmCookie;
            if ($cookie === null) {
                $cookie = $paytmAuth->verifyOtp($pending, $data['otp']);
                $request->session()->put('service.paytm', [
                    'phone' => $pending['phone'] ?? null,
                    'expires_at' => now()->addMinutes(20)->timestamp,
                    'verified_cookie' => Crypt::encryptString($cookie),
                ]);
            }
            return $this->finishPaytm($request, $paytmBusiness, $cookie, $pending['phone'] ?? null);
        } else abort(404);
        $this->save($request, $provider, $pending, $credentials);
        $request->session()->forget('service.'.$provider);
        return redirect()->route('services.index')->with('success', 'Payment service connected.');
    }

    public function stores(Request $request)
    {
        $pending = $this->pending($request, 'phonepe');
        if (! is_array($pending)) {
            return $pending;
        }
        return view('services.stores', ['groups' => $pending['groups'] ?? []]);
    }

    public function selectStore(Request $request, PhonePeService $phonepe)
    {
        $pending = $this->pending($request, 'phonepe');
        if (! is_array($pending)) {
            return $pending;
        }
        $data = $request->validate(['store' => ['required', 'integer', 'min:0']]);
        $store = $pending['groups'][$data['store']] ?? null;
        abort_unless(is_array($store), 422);
        $credentials = $phonepe->selectStore($pending['credentials'], $store);
        $this->save($request, 'phonepe', $pending, $credentials);
        $request->session()->forget('service.phonepe');
        return redirect()->route('services.index')->with('success', 'PhonePe store connected.');
    }

    private function save(Request $request, string $provider, array $data, array $credentials): void
    {
        $this->saveForUser($request->user(), $provider, $data, $credentials);
    }

    private function saveForUser(User $user, string $provider, array $data, array $credentials): void
    {
        $name = trim((string) ($data['display_name'] ?? ''));
        if ($name === '') throw ValidationException::withMessages(['display_name' => 'Enter the name shown on the payment page.']);
        $upi = $data['upi_id'] ?? '';
        $fingerprint = GatewayConnection::fingerprint($provider, $credentials, $data['phone'] ?? null, $upi);
        $reconnect = request()->session()->get('service.reconnect');
        $existing = null;
        if (is_array($reconnect) && ($reconnect['provider'] ?? '') === $provider && ! empty($reconnect['id'])) {
            $existing = $user->gateways()->whereKey($reconnect['id'])->where('provider', $provider)->first();
        }
        $existing ??= $user->gateways()->where('fingerprint', $fingerprint)->first();
        // Same merchant logging in again must refresh the stored cookie/token, even if the fingerprint changed.
        if (! $existing && $upi !== '') {
            $existing = $user->gateways()->where('provider', $provider)->where('upi_id', $upi)->first();
        }
        $sameUpi = $upi !== ''
            ? $user->gateways()->where('provider', $provider)->where('upi_id', $upi)->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))->exists()
            : false;
        if ($sameUpi) {
            throw ValidationException::withMessages(['upi_id' => 'This UPI ID is already saved for '.$provider.'.']);
        }
        $values = [
            'provider' => $provider,
            'phone' => $data['phone'] ?? null,
            'display_name' => $name,
            'upi_id' => $upi,
            'credentials' => $credentials,
            'fingerprint' => $fingerprint,
        ];
        if ($existing) {
            // Always refresh name / UPI / cookie; keep limits + enabled as-is.
            $existing->update($values + [
                'min_amount' => $existing->min_amount,
                'max_amount' => $existing->max_amount,
                'usage_limit' => $existing->usage_limit,
                'usage_total' => $existing->usage_total,
                'daily_limit' => $existing->daily_limit,
                'monthly_limit' => $existing->monthly_limit,
                'enabled' => $existing->enabled,
            ]);
            $existing->applyDefaultLimits();
        } else {
            $user->gateways()->create($values + [
                'min_amount' => GatewayConnection::DEFAULT_MIN_AMOUNT,
                'max_amount' => GatewayConnection::DEFAULT_MAX_AMOUNT,
                'usage_limit' => GatewayConnection::DEFAULT_USAGE_LIMIT,
                'usage_total' => '0.00',
                'daily_limit' => GatewayConnection::DEFAULT_DAILY_LIMIT,
                'monthly_limit' => GatewayConnection::DEFAULT_MONTHLY_LIMIT,
                'enabled' => false,
            ]);
        }
        Audit::record($existing ? 'service.reconnected' : 'service.connected', $provider, $user->id);
    }

    private function savedMessage(Request $request, string $created, string $refreshed): string
    {
        $wasReconnect = $request->session()->has('service.reconnect');
        $request->session()->forget('service.reconnect');

        return $wasReconnect ? $refreshed : $created;
    }

    private function finishPaytm(Request $request, PaytmBusinessService $paytmBusiness, string $cookie, ?string $phone)
    {
        $result = $this->connectPaytm($paytmBusiness, $cookie);
        $result['phone'] = $result['phone'] ?: $phone;
        $result['upi_id'] = $result['upi_id'] ?: $this->savedPaytmUpi($request->user(), $result['credentials']);
        if ($result['upi_id'] === '') {
            $request->session()->put('service.paytm', [
                'expires_at' => now()->addMinutes(20)->timestamp,
                'connected' => Crypt::encryptString(json_encode($result)),
            ]);

            return redirect()->route('services.otp', 'paytm');
        }

        return $this->savePaytm($request, $result);
    }

    private function savePaytm(Request $request, array $result)
    {
        $this->save($request, 'paytm', $result, $result['credentials']);
        $request->session()->forget('service.paytm');

        return redirect()->route('services.index')->with('success', $this->savedMessage($request, 'Paytm Auto Business connected.', 'Paytm session refreshed.'));
    }

    /** Previously saved UPI ID for the same Paytm merchant of this user. */
    private function savedPaytmUpi(User $user, array $credentials): string
    {
        $mid = (string) ($credentials['MID'] ?? '');
        foreach ($user->gateways()->where('provider', 'paytm')->orderByDesc('id')->get() as $gateway) {
            if ($mid !== '' && strcasecmp((string) ($gateway->credentials['MID'] ?? ''), $mid) === 0 && PaytmBusinessService::isUpi($gateway->upi_id)) {
                return trim($gateway->upi_id);
            }
        }

        return '';
    }

    private function paytmUpiRules(): array
    {
        return ['required', 'string', 'max:100', 'regex:'.PaytmBusinessService::UPI_PATTERN];
    }

    private function paytmUpiMessages(): array
    {
        return ['upi_id.regex' => 'Enter the UPI ID shown under your Paytm QR, for example paytm.s1abcde@pty. An email address will not work.'];
    }

    private function connectPaytm(PaytmBusinessService $paytmBusiness, string $cookie): array
    {
        $last = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return $paytmBusiness->connect(['cookie' => $cookie], true);
            } catch (ValidationException $e) {
                $last = $e;
                if ($attempt < 3) {
                    usleep(700000);
                }
            }
        }

        throw $last ?? ValidationException::withMessages(['cookie' => 'Paytm login succeeded but the dashboard session was not ready. Try again.']);
    }

    private function userFromImportToken(string $token): User
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, 8, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            abort(419, 'Paytm connect link expired. Open Connect Paytm Auto Business again.');
        }
        if (! is_array($payload) || ($payload['exp'] ?? 0) < time() || empty($payload['user_id'])) {
            abort(419, 'Paytm connect link expired. Open Connect Paytm Auto Business again.');
        }
        $user = User::query()->find($payload['user_id']);
        abort_unless($user, 419, 'Paytm connect link is invalid.');

        return $user;
    }

    public function toggle(Request $request, GatewayConnection $connection)
    {
        abort_unless($connection->user_id === $request->user()->id, 404);
        $request->validate(['enabled' => ['required', 'boolean']]);
        $enabled = $request->boolean('enabled');
        if ($enabled) {
            $connection->applyDefaultLimits();
            $this->assertCanEnable($connection);
        }
        $connection->update(['enabled' => $enabled]);

        $limitText = ($connection->min_amount !== null && $connection->max_amount !== null)
            ? ('₹'.$connection->min_amount.'–₹'.$connection->max_amount)
            : 'no limit set';

        return back()->with('success', $enabled ? 'Service enabled for '.$limitText.'.' : 'Service disabled.');
    }

    public function rename(Request $request, GatewayConnection $connection)
    {
        abort_unless($connection->user_id === $request->user()->id, 404);
        $rules = ['display_name' => ['required', 'string', 'max:80']];
        if ($connection->provider === 'paytm' && $request->has('upi_id')) {
            $rules['upi_id'] = $this->paytmUpiRules();
        }
        $data = $request->validate($rules, $this->paytmUpiMessages());
        if (isset($data['upi_id']) && $request->user()->gateways()->where('provider', 'paytm')->where('upi_id', $data['upi_id'])->where('id', '!=', $connection->id)->exists()) {
            throw ValidationException::withMessages(['upi_id' => 'This UPI ID is already saved for paytm.']);
        }
        $connection->update(['display_name' => trim($data['display_name'])] + $data);
        if ($connection->wasChanged('upi_id')) {
            Audit::record('service.upi_updated', 'paytm #'.$connection->id);
        }

        return back()->with('success', isset($data['upi_id']) ? 'Merchant details saved.' : 'Payment page name saved.');
    }

    public function updateLimits(Request $request, GatewayConnection $connection)
    {
        abort_unless($connection->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'min_amount' => Money::rules(1),
            'max_amount' => Money::rules(1),
            'usage_limit' => Money::rules(1),
            'daily_limit' => Money::rules(1),
            'monthly_limit' => Money::rules(1),
        ]);
        $min = Money::decimal(Money::paise((string) $data['min_amount']));
        $max = Money::decimal(Money::paise((string) $data['max_amount']));
        $usage = Money::decimal(Money::paise((string) $data['usage_limit']));
        $daily = Money::decimal(Money::paise((string) $data['daily_limit']));
        $monthly = Money::decimal(Money::paise((string) $data['monthly_limit']));
        if (Money::paise($min) > Money::paise($max)) {
            throw ValidationException::withMessages(['min_amount' => 'Minimum must be less than or equal to maximum.']);
        }
        if (Money::paise($usage) < Money::paise($min)) {
            throw ValidationException::withMessages(['usage_limit' => 'Max collect must be at least the per-payment minimum (₹'.$min.').']);
        }
        if (Money::paise($daily) < Money::paise($min)) {
            throw ValidationException::withMessages(['daily_limit' => 'Per day limit must be at least the per-payment minimum (₹'.$min.').']);
        }
        if (Money::paise($monthly) < Money::paise($daily)) {
            throw ValidationException::withMessages(['monthly_limit' => 'Per month limit must be at least the per day limit (₹'.$daily.').']);
        }
        $connection->min_amount = $min;
        $connection->max_amount = $max;
        $connection->usage_limit = $usage;
        $connection->daily_limit = $daily;
        $connection->monthly_limit = $monthly;
        if ($connection->usage_total === null) {
            $connection->usage_total = '0.00';
        }
        if ($connection->enabled) {
            $this->assertCanEnable($connection);
        }
        $connection->save();

        return back()->with('success', 'Limits saved: ₹'.$min.'–₹'.$max.' per payment, day ₹'.$daily.', month ₹'.$monthly.', max collect ₹'.$usage.'.');
    }

    public function resetUsage(Request $request, GatewayConnection $connection)
    {
        abort_unless($connection->user_id === $request->user()->id, 404);
        $connection->update([
            'enabled' => false,
            'usage_total' => '0.00',
            'usage_limit' => null,
        ]);
        Audit::record('service.usage_reset', $connection->provider.' #'.$connection->id);

        return back()->with('success', 'Collect limit reset. Set a new max collect limit, then enable the service again.');
    }

    private function assertCanEnable(GatewayConnection $connection): void
    {
        if ($connection->provider === 'paytm' && ! PaytmBusinessService::isUpi($connection->upi_id)) {
            throw ValidationException::withMessages([
                'service' => 'Set a valid merchant UPI ID in Edit Details before enabling this service.',
            ]);
        }
        if (! $connection->hasAmountLimit()) {
            throw ValidationException::withMessages([
                'service' => 'Set an amount limit (min–max) before enabling this service.',
            ]);
        }
        if (! $connection->hasUsageLimit()) {
            throw ValidationException::withMessages([
                'service' => 'Set a max collect limit before enabling this service.',
            ]);
        }
        if (! $connection->hasDailyLimit()) {
            throw ValidationException::withMessages([
                'service' => 'Set a per day limit before enabling this service.',
            ]);
        }
        if (! $connection->hasMonthlyLimit()) {
            throw ValidationException::withMessages([
                'service' => 'Set a per month limit before enabling this service.',
            ]);
        }
        if ($connection->isUsageExhausted()) {
            throw ValidationException::withMessages([
                'service' => 'Max collect is reached. Reset the limit, set a new max collect, then enable again.',
            ]);
        }
    }
    public function destroy(Request $request, GatewayConnection $connection)
    {
        abort_unless($connection->user_id === $request->user()->id, 404);
        $provider = $connection->provider;
        $connection->delete();
        Audit::record('service.deleted', $provider);

        return back()->with('success', 'Service deleted.');
    }
}
