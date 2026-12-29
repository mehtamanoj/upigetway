<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class CompleteProfile
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->isAdmin() && $user->profile_pending
            && ! $request->routeIs('account.edit', 'account.update', 'profile.password', 'logout')) {
            return redirect()->route('account.edit');
        }
        return $next($request);
    }
}
