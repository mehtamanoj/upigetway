<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentVerifier;
use App\Services\Payments\GooglePayService;
use Illuminate\Http\Request;

class GooglePayEventController extends Controller
{
    public function store(Request $request, GooglePayService $googlePay, PaymentVerifier $verifier)
    {
        $request->validate(['message' => ['required', 'string', 'max:4000']]);
        $payment = $googlePay->parse($request->string('message')->toString());
        // This retains the existing trusted notification-sender integration. It is not a bank-signed webhook.
        $googlePay->record($request->user(), $payment);

        $confirmed = 0;
        Order::query()
            ->with('gateway')
            ->where('user_id', $request->user()->id)
            ->where('status', 'PENDING')
            ->whereHas('gateway', fn ($query) => $query->where('provider', 'googlepay'))
            ->orderBy('id')
            ->each(function (Order $order) use ($verifier, &$confirmed) {
                try {
                    if ($verifier->verify($order, $order->submitted_utr)->status === 'SUCCESS') {
                        $confirmed++;
                    }
                } catch (\Throwable) {
                    // Keep the credit stored; checkout polling and cron retry the match.
                }
            });

        return response()->json([
            'message' => 'Data received and saved successfully.',
            'confirmed' => $confirmed,
        ]);
    }

    public function index(Request $request, GooglePayService $googlePay)
    {
        return response()->json(['transactions' => $googlePay->recent($request->user())]);
    }
}
