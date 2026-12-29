<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Support\RegisterCaptcha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['mobile' => ['required', 'digits:10'], 'password' => ['required', 'string']]);
        $user = User::where('mobile', $data['mobile'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || $user->acc_ban === 'on') {
            throw ValidationException::withMessages(['mobile' => 'Unable to sign in with those details.']);
        }
        Auth::login($user, $request->boolean('remember'));
        $user->update(['acc_lock' => 0]);
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }
    public function captcha(Request $request)
    {
        $code = RegisterCaptcha::code();
        $request->session()->put('register_captcha', $code);
        [$body, $type] = RegisterCaptcha::image($code);

        return response($body)->header('Content-Type', $type)->header('Cache-Control', 'no-store');
    }
    public function checkRegister(Request $request)
    {
        $this->verifyCaptcha($request);
        $request->validate([
            'name' => ['required', 'string', 'max:255'], 'mobile' => ['required', 'digits:10', 'unique:users'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
        ]);

        return response()->json(['ok' => true]);
    }
    private function verifyCaptcha(Request $request): void
    {
        $expected = (string) $request->session()->get('register_captcha', '');
        $given = strtoupper(trim((string) $request->input('captcha')));
        if ($expected === '' || ! hash_equals($expected, $given)) {
            throw ValidationException::withMessages(['captcha' => 'Invalid captcha. Please try again.']);
        }
    }
    public function register(Request $request)
    {
        $this->verifyCaptcha($request);
        $request->session()->forget('register_captcha');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'mobile' => ['required', 'digits:10', 'unique:users'],
            'email' => ['required', 'email', 'max:255', 'unique:users'], 'company' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $data['company'] = $data['company'] ?? '';
        User::create($data + ['role' => 'User', 'user_token' => Str::random(64), 'callback_secret' => Str::random(64), 'expiry' => now()->addDays(30)->toDateString(), 'profile_pending' => true]);
        return redirect()->route('login')->with('success', 'Account registered successfully. Please login to continue.');
    }
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));
        return back()->with('success', 'If this email is registered, a password reset link has been sent.');
    }
    public function reset(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'token' => ['required'], 'password' => ['required', 'confirmed', PasswordRule::min(8)]]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->update(['password' => $password, 'remember_token' => Str::random(60), 'acc_lock' => 0]);
        });
        if ($status !== Password::PasswordReset) throw ValidationException::withMessages(['email' => __($status)]);
        return redirect()->route('login')->with('success', 'Password reset. You can sign in now.');
    }
}
