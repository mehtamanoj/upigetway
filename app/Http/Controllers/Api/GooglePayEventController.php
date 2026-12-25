<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GooglePayEventController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['message' => ['required', 'string', 'max:4000']]);
        $text = $request->string('message')->toString();
        if (! preg_match('/INR ([0-9.]+) has been received from (.*?) by (.*?) on .*? at .*? IST with ID (\d{12}).*?Axis Bank/s', $text, $m)) {
            throw ValidationException::withMessages(['message' => 'Invalid payment notification format.']);
        }
        try { $amount = Money::decimal(Money::paise($m[1])); } catch (\InvalidArgumentException) { throw ValidationException::withMessages(['message' => 'Invalid amount.']); }
        // This retains the existing trusted notification-sender integration. It is not a bank-signed webhook.
        DB::transaction(function () use ($request, $m, $amount) {
            DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            if (DB::table('googlepay_transactions')->where('user_id', $request->user()->id)->where('utr', $m[4])->exists()) return;
            DB::table('googlepay_transactions')->insert(['user_id' => $request->user()->id, 'user_token' => $request->user()->user_token, 'amount' => $amount, 'customer_name' => trim($m[2]), 'company_name' => trim($m[3]), 'utr' => $m[4], 'date' => now(), 'paymentTimestamp' => time()]);
        });
        return response()->json(['message' => 'Data received and saved successfully.']);
    }
    public function index(Request $request)
    {
        return response()->json(['transactions' => DB::table('googlepay_transactions')->where('user_id', $request->user()->id)->latest('id')->limit(100)->get(['amount', 'utr', 'customer_name', 'date', 'paymentTimestamp'])]);
    }
}
