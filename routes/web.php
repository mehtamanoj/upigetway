<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentOverviewController;
use App\Http\Controllers\PaymentReportController;
use App\Http\Controllers\PaymentServiceController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/register/captcha', [AuthController::class, 'captcha'])->middleware('throttle:60,1')->name('register.captcha');
    Route::post('/register/check', [AuthController::class, 'checkRegister'])->middleware('throttle:20,1')->name('register.check');
    Route::view('/forgot-password', 'auth.forgot')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset', ['token' => $token, 'email' => request('email')]))->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active', 'profile.complete'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/developers', DeveloperController::class)->name('developers');
    Route::get('/account', [ProfileController::class, 'account'])->name('account.edit');
    Route::put('/account', [ProfileController::class, 'updateAccount'])->name('account.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/cancel-button', [ProfileController::class, 'cancelButton'])->name('profile.cancel');
    Route::put('/profile/upi-apps', [ProfileController::class, 'upiApps'])->name('profile.upi-apps');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/token', [ProfileController::class, 'token'])->name('profile.token');

    Route::get('/services', [PaymentServiceController::class, 'index'])->name('services.index');
    Route::get('/services/multi', [PaymentServiceController::class, 'multi'])->name('services.multi');
    Route::get('/services/phonepe/stores', [PaymentServiceController::class, 'stores'])->name('services.stores');
    Route::post('/services/phonepe/stores', [PaymentServiceController::class, 'selectStore'])->name('services.stores.select');
    Route::get('/services/{provider}/connect', [PaymentServiceController::class, 'create'])->name('services.create');
    Route::post('/services/{provider}/connect', [PaymentServiceController::class, 'connect'])->name('services.connect');
    Route::get('/services/{provider}/otp', [PaymentServiceController::class, 'otp'])->name('services.otp');
    Route::post('/services/{provider}/otp', [PaymentServiceController::class, 'verify'])->name('services.verify');
    Route::patch('/services/{connection}/name', [PaymentServiceController::class, 'rename'])->name('services.rename');
    Route::patch('/services/{connection}/limits', [PaymentServiceController::class, 'updateLimits'])->name('services.limits');
    Route::post('/services/{connection}/reset-usage', [PaymentServiceController::class, 'resetUsage'])->name('services.reset-usage');
    Route::patch('/services/{connection}', [PaymentServiceController::class, 'toggle'])->name('services.toggle');
    Route::delete('/services/{connection}', [PaymentServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/payments/report', [PaymentReportController::class, 'index'])->name('payments.report');
    Route::get('/payments/overview', [PaymentOverviewController::class, 'index'])->name('payments.overview');
    Route::get('/payment-links', [OrderController::class, 'links'])->name('orders.links');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/verify', [OrderController::class, 'verify'])->name('orders.verify');
    Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');

    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::post('/support', [SupportController::class, 'store'])->name('support.store');
    Route::get('/support/{id}', [SupportController::class, 'show'])->whereNumber('id')->name('support.show');
    Route::post('/support/{id}/reply', [SupportController::class, 'reply'])->whereNumber('id')->name('support.reply');
    Route::patch('/support/{id}', [SupportController::class, 'status'])->whereNumber('id')->name('support.status');

    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet', [WalletController::class, 'request'])->name('wallet.request');

    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::get('/subscription', [PlanController::class, 'subscription'])->name('plans.subscription');
    Route::post('/plans/{plan}/buy', [PlanController::class, 'buy'])->middleware('throttle:10,1')->name('plans.buy');
    Route::get('/plans/payments/{purchase}/status', [PlanController::class, 'status'])->middleware('throttle:30,1')->name('plans.status');
    Route::post('/plans/payments/{purchase}/utr', [PlanController::class, 'utr'])->middleware('throttle:10,1')->name('plans.utr');

    Route::middleware('admin')->group(function () {
        Route::get('/admin/plans', [PlanController::class, 'admin'])->name('admin.plans');
        Route::post('/admin/plans', [PlanController::class, 'store'])->name('admin.plans.store');
        Route::patch('/admin/plans/collector', [PlanController::class, 'collector'])->name('admin.plans.collector');
        Route::patch('/admin/plans/payments/{purchase}', [PlanController::class, 'review'])->name('admin.plans.review');
        Route::patch('/admin/plans/{plan}', [PlanController::class, 'update'])->name('admin.plans.update');
        Route::delete('/admin/plans/{plan}', [PlanController::class, 'destroy'])->name('admin.plans.destroy');
        Route::get('/admin/agents', [AgentController::class, 'index'])->name('admin.agents');
        Route::patch('/admin/agents/{agent}', [AgentController::class, 'renew'])->name('admin.agents.renew');
        Route::get('/admin/payouts', [WalletController::class, 'admin'])->name('admin.payouts');
        Route::patch('/admin/payouts/{id}', [WalletController::class, 'review'])->whereNumber('id')->name('admin.payouts.review');
    });
});

Route::get('/cron', function () {
    set_time_limit(0);
    Artisan::call('cron:run', ['task' => 'minute']);

    return response(Artisan::output(), 200)->header('Content-Type', 'text/plain; charset=UTF-8');
})->name('cron');

// Token-authenticated (no Laravel session) so bookmarklet/extension can POST from dashboard.paytm.com.
Route::get('/services/paytm/import-cookie', function () {
    return redirect()
        ->route('services.create', 'paytm')
        ->with('success', 'This URL only accepts a POST from the Paytm helper/extension. Open Connect Paytm Auto Business, log into Paytm, then send the session from there.');
});
Route::post('/services/paytm/import-cookie', [PaymentServiceController::class, 'importPaytmCookie'])->name('services.paytm.import');
Route::get('/services/paytm/helper.js', [PaymentServiceController::class, 'paytmHelperScript'])->name('services.paytm.helper');

Route::get('/pay/{token}', [CheckoutController::class, 'show'])->name('checkout');
Route::get('/pay/{token}/qr', [CheckoutController::class, 'qr'])->name('checkout.qr');
Route::get('/pay/{token}/status', [CheckoutController::class, 'status'])->name('checkout.status');
Route::post('/pay/{token}/verify', [CheckoutController::class, 'verify'])->name('checkout.verify');
Route::post('/pay/{token}/collect', [CheckoutController::class, 'collect'])->name('checkout.collect');
