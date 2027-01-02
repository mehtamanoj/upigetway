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
        $request->merge([
            'order_id' => $request->input('client_txn_id', $request->input('order_id')),
            'remark1' => $request->input('p_info', $request->input('remark1')),
            'customer_email' => $request->filled('customer_email') ? $request->input('customer_email') : null,
        ]);

        try {
            $data = $request->validate(\App\Http\Controllers\OrderController::rules());
            $order = $service->create($request->user(), $data);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: 'Unable to create order';
            if (str_contains(strtolower($msg), 'subscription') || str_contains(strtolower($msg), 'expired')) {
                $msg = 'Your Plan Already Expired';
            }

            return response()->json(['status' => false, 'msg' => $msg, 'message' => $msg], 422);
        }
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
        $txnId = trim((string) ($request->input('client_txn_id') ?: $request->input('order_id')));
        if ($txnId === '' || strlen($txnId) > 100) {
            return response()->json(['status' => false, 'msg' => 'client_txn_id is required', 'data' => [], 'message' => 'Order id is required', 'result' => null], 422);
        }

        $query = $request->user()->orders()->where('order_id', $txnId);
        $txnDate = trim((string) $request->input('txn_date'));
        if ($txnDate !== '') {
            $date = \DateTime::createFromFormat('d-m-Y', $txnDate) ?: \DateTime::createFromFormat('Y-m-d', $txnDate);
            if ($date instanceof \DateTime) {
                $query->whereDate('create_date', $date->format('Y-m-d'));
            }
        }

        $order = $query->first();
        if (! $order) {
            return response()->json([
                'status' => false,
                'msg' => 'Record not found',
                'data' => [],
                'message' => 'Order not found',
                'result' => null,
            ], 404);
        }

        $payload = $order->webhookPayload();
        $legacy = array_merge([
            'txnStatus' => $order->status === 'SUCCESS' ? 'COMPLETED' : $order->status,
            'resultInfo' => 'Transaction '.$order->status,
            'orderId' => $order->order_id,
            'status' => $order->status,
            'amount' => $order->amount,
            'date' => $order->create_date?->format('Y-m-d H:i:s'),
            'utr' => $order->utr,
        ], $order->gatewayShare());

        return response()->json([
            'status' => true,
            'msg' => 'Transaction found',
            'data' => [
                'id' => $order->id,
                'customer_vpa' => $payload['customer_vpa'],
                'amount' => (float) $order->amount,
                'client_txn_id' => $order->order_id,
                'customer_name' => $payload['customer_name'],
                'customer_email' => $payload['customer_email'],
                'customer_mobile' => $payload['customer_mobile'],
                'p_info' => $payload['p_info'],
                'upi_txn_id' => $payload['upi_txn_id'],
                'status' => strtolower((string) $order->status),
                'remark' => $payload['remark'],
                'udf1' => $payload['udf1'],
                'udf2' => $payload['udf2'],
                'udf3' => $payload['udf3'],
                'redirect_url' => $payload['redirect_url'],
                'txnAt' => $payload['txnAt'],
                'createdAt' => $payload['createdAt'],
                'Merchant' => [
                    'name' => $request->user()->company ?: $request->user()->name,
                    'upi_id' => $order->payee_vpa,
                ],
            ],
            'message' => 'Transaction '.$order->status,
            'result' => $legacy,
        ]);
    }
}
