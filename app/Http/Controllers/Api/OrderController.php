<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Services\Payments\BharatPeService;
use App\Support\UpiIntent;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request, OrderService $service)
    {
        $order = $service->create($request->user(), $request->validate(\App\Http\Controllers\OrderController::rules()));
        $amount = rtrim(rtrim(number_format((float) $order->payableAmount(), 2, '.', ''), '0'), '.');
        $note = (string) $order->HDFC_TXNID;
        $payeeVpa = trim((string) $order->payee_vpa);
        if (($order->gateway?->provider ?? '') === 'bharatpe' || preg_match('/^bharatpe/i', $payeeVpa)) {
            $normalized = app(BharatPeService::class)->normalizeUpi($payeeVpa);
            if ($normalized !== '') {
                $payeeVpa = $normalized;
            }
        }
        $query = UpiIntent::query($payeeVpa, [
            'pn' => $request->user()->company ?: $request->user()->name,
            'am' => $amount,
            'tn' => $note,
            'tr' => $note,
        ]);

        return response()->json([
            'status' => true,
            'msg' => 'Order Created',
            'data' => [
                'order_id' => (int) $order->id,
                'amount' => $order->amount,
                'payable_amount' => $order->payableAmount(),
                'payment_url' => route('checkout', $order->link->link_token),
                'upi_id_hash' => hash('sha256', $payeeVpa),
                'upi_intent' => [
                    'bhim_link' => 'upi://pay?'.$query,
                    'phonepe_link' => 'phonepe://pay?'.$query,
                    'paytm_link' => 'paytmmp://pay?'.$query,
                    'gpay_link' => 'tez://upi/pay?'.$query,
                ],
            ],
        ], 201);
    }

    public function status(Request $request)
    {
        $request->validate(['order_id' => ['required', 'string', 'max:100']]);
        $order = $request->user()->orders()->where('order_id', $request->input('order_id'))->first();
        if (! $order) return response()->json(['status' => 'COMPLETED', 'message' => 'Order not found', 'result' => null], 404);
        return response()->json(['status' => 'COMPLETED', 'message' => 'Transaction '.$order->status, 'result' => array_merge([
            'txnStatus' => $order->status === 'SUCCESS' ? 'COMPLETED' : $order->status, 'resultInfo' => 'Transaction '.$order->status,
            'orderId' => $order->order_id, 'status' => $order->status, 'amount' => $order->amount, 'date' => $order->create_date?->format('Y-m-d H:i:s'), 'utr' => $order->utr,
        ], $order->gatewayShare())]);
    }
}
