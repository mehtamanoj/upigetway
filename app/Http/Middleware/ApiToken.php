<?php
namespace App\Http\Middleware;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
class ApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken() ?: $request->input('user_token') ?: $request->input('key');
        $user = is_string($token) && strlen($token) >= 16 ? User::where('user_token', $token)->first() : null;
        if (! $user) return response()->json(['status' => false, 'msg' => 'Invalid user token.', 'message' => 'Invalid user token.'], 401);
        if ($user->acc_ban === 'on' || $user->acc_lock >= 3) return response()->json(['status' => false, 'msg' => 'Account is disabled or locked.', 'message' => 'Account is disabled or locked.'], 403);
        $request->setUserResolver(fn () => $user);
        return $next($request);
    }
}
