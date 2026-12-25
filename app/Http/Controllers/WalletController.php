<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WalletService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        return view('wallet', ['payouts' => DB::table('payout_requests')->where('user_id', $request->user()->id)->latest('id')->paginate(20), 'entries' => DB::table('wallet_entries')->where('user_id', $request->user()->id)->latest('id')->limit(30)->get()]);
    }
    public function request(Request $request, WalletService $wallet)
    {
        $data = $request->validate(['amount' => Money::rules(config('payments.minimum_payout'))]);
        DB::transaction(function () use ($request, $data, $wallet) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $id = DB::table('payout_requests')->insertGetId(['user_id' => $user->id, 'amount' => $data['amount'], 'status' => 'Pending', 'requested_at' => now()]);
            $wallet->change($user, -Money::paise((string) $data['amount']), 'Payout request #'.$id, 'payout:'.$id);
        });
        return back()->with('success', 'Payout request submitted.');
    }
    public function admin()
    {
        return view('admin.payouts', ['payouts' => DB::table('payout_requests')->join('users', 'users.id', '=', 'payout_requests.user_id')->select('payout_requests.*', 'users.name')->orderByDesc('payout_requests.id')->paginate(20)]);
    }
    public function review(Request $request, int $id, WalletService $wallet)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['Approved', 'Rejected'])]]);
        DB::transaction(function () use ($id, $data, $wallet) {
            $payout = DB::table('payout_requests')->where('id', $id)->lockForUpdate()->first();
            if (! $payout || $payout->status !== 'Pending') throw ValidationException::withMessages(['payout' => 'Payout already processed or not found.']);
            if ($data['status'] === 'Rejected') {
                $user = User::whereKey($payout->user_id)->lockForUpdate()->firstOrFail();
                $wallet->change($user, Money::paise($payout->amount), 'Payout #'.$id.' refunded', 'payout-refund:'.$id);
            }
            DB::table('payout_requests')->where('id', $id)->update(['status' => $data['status'], 'processed_at' => now()]);
            Audit::record('payout.reviewed', 'Payout #'.$id.': '.$data['status']);
        });
        return back()->with('success', 'Payout status saved. Approval records an externally completed transfer.');
    }
}
