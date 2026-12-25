<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->user()->acc_ban === 'on', 403, 'Your account is disabled. Contact support.');
        return $next($request);
    }
}
