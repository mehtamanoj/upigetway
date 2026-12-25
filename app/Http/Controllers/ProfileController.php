<?php
namespace App\Http\Controllers;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
class ProfileController extends Controller
{
    public function edit() { return view('profile'); }
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)],
            'company' => ['nullable', 'string', 'max:255'], 'location' => ['nullable', 'string', 'max:255'],
            'callback_url' => ['nullable', 'url:https', 'max:2048'],
            'redirect_url' => ['nullable', 'url:http,https', 'max:2048'],
            'payment_theme' => ['required', Rule::in(['theme_default', 'theme_1', 'theme_2', 'theme_3'])],
        ]);
        $request->user()->update($data);
        return back()->with('success', 'Profile saved.');
    }
    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', Password::min(8)]]);
        $request->user()->update(['password' => $data['password'], 'remember_token' => Str::random(60)]);
        $request->session()->regenerate();
        return back()->with('success', 'Password changed.');
    }
    public function token(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $request->user()->update(['user_token' => Str::random(64)]);
        Audit::record('api_token.rotated', 'API token replaced.');
        return back()->with('success', 'API token replaced. Update your integration with the new token.');
    }
}
