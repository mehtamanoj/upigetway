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
    public function cancelButton(Request $request)
    {
        abort_if($request->user()->isAdmin(), 404);
        $request->user()->update([
            'hide_cancel_button' => $request->boolean('hide_cancel_button'),
        ]);

        return back()->with('payment_setting_alert', true);
    }

    public function upiApps(Request $request)
    {
        abort_if($request->user()->isAdmin(), 404);
        $visibility = [];
        foreach (array_keys(\App\Models\User::upiApps()) as $app) {
            $visibility[$app] = ! $request->boolean('hide_apps.'.$app);
        }
        $request->user()->update(['upi_app_visibility' => $visibility]);

        return back()->with('payment_setting_alert', true);
    }
    public function account() { return view('account'); }
    public function updateAccount(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'company' => ['required', 'string', 'max:95'],
            'location' => ['required', Rule::in(config('business.states'))],
            'website_url' => ['required', 'url:http,https', 'max:500'],
            'app_url' => ['nullable', 'url:http,https', 'max:500'],
            'whatsapp_no' => ['required', 'digits:10'],
            'business_category' => ['required', Rule::in(array_keys(config('business.categories')))],
            'business_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'company.required' => 'Please enter a business name',
            'location.required' => 'Please select a state!',
            'website_url.required' => 'Please enter a valid business url',
            'website_url.url' => 'Please enter a valid business url',
            'app_url.url' => 'Please enter a valid app url',
            'whatsapp_no.required' => 'Please enter whatsapp no.',
            'whatsapp_no.digits' => 'Your whatsapp no. must consist of 10 digits',
            'business_category.required' => 'Please select your business type!',
        ]);

        $user = $request->user();
        $wasPending = (bool) $user->profile_pending;
        unset($data['business_logo']);

        if ($request->hasFile('business_logo')) {
            $file = $request->file('business_logo');
            $name = Str::random(40).'.'.$file->extension();
            $file->move(public_path('uploads/business-logos'), $name);
            if ($user->business_logo) {
                @unlink(public_path('uploads/business-logos/'.basename($user->business_logo)));
            }
            $data['business_logo'] = $name;
        }

        $user->update($data + ['profile_pending' => false]);

        return ($wasPending ? redirect()->route('dashboard') : back())->with('success', 'Profile updated successfully.');
    }
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)],
            'company' => ['nullable', 'string', 'max:255'], 'location' => ['nullable', 'string', 'max:255'],
            'callback_url' => ['nullable', 'url:http,https', 'max:2048'],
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
