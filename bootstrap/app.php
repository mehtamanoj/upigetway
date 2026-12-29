<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
        $middleware->validateCsrfTokens(except: [
            'paytm/callback',
            'services/paytm/import-cookie',
        ]);
        $middleware->alias([
            'api.token' => \App\Http\Middleware\ApiToken::class,
            'admin' => \App\Http\Middleware\AdminOnly::class,
            'active' => \App\Http\Middleware\ActiveAccount::class,
            'profile.complete' => \App\Http\Middleware\CompleteProfile::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('cron:run hdfc')->everyThirtyMinutes()->timezone('Asia/Kolkata');
        $schedule->command('cron:run daily')->twiceDaily(0, 12)->timezone('Asia/Kolkata');
        $schedule->command('cron:run minute')->everyMinute()->timezone('Asia/Kolkata');
        $schedule->command('cron:run upi')->everyMinute()->timezone('Asia/Kolkata');
        $schedule->command('cron:run payouts')->everyMinute()->timezone('Asia/Kolkata');
        $schedule->command('cron:run sbi')->everyMinute()->timezone('Asia/Kolkata');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
