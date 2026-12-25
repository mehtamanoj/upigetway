<?php
namespace App\Services;

use App\Models\Order;
use App\Services\Payments\FreechargeService;
use App\Services\Payments\HdfcService;
use App\Services\Payments\MerchantServices;
use App\Services\Payments\PaytmBusinessService;
use App\Services\Payments\PhonePeService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class PaymentVerifier
{
    public function __construct(private OrderService $orders, private MerchantServices $services, private HdfcService $hdfc, private PhonePeService $phonepe, private FreechargeService $freecharge) {}

    public function verify(Order $order, ?string $submittedUtr = null): Order
    {
        if ($order->status !== 'PENDING') return $order;
        $gateway = $order->gateway;
        if (! $gateway) throw ValidationException::withMessages(['service' => 'Payment service details are unavailable.']);
        $c = $gateway->credentials ?? [];
        $reference = $order->paytm_txn_ref ?: $order->byteTransactionId;
        $match = null;
        switch ($gateway->provider) {
            case 'paytm':
                // Fast securegw check first. Checkout waits 15s after QR, then polls every 5s.
                $data = Http::timeout(8)->connectTimeout(3)->get(config('payments.paytm_status_url'), ['JsonData' => json_encode(['MID' => $c['MID'], 'ORDERID' => $reference])])->throw()->json() ?? [];
                if (($data['STATUS'] ?? '') === 'TXN_SUCCESS' && ($data['MID'] ?? '') === $c['MID'] && ($data['ORDERID'] ?? '') === $reference) {
                    $match = [
                        'utr' => $data['BANKTXNID'] ?? $data['UTR'] ?? '',
                        'amount' => $data['TXNAMOUNT'] ?? null,
                        'transactionId' => $data['TXNID'] ?? null,
                        'collectionMode' => $data['PAYMENTMODE'] ?? 'UPI',
                        'vpa' => $this->paytmPayerVpa($data),
                    ];
                    // Enrich customer VPA + full additionalInfo via dashboard (TXNID detail, then list match).
                    if (! empty($c['cookie'])) {
                        try {
                            $detail = app(PaytmBusinessService::class)->enrichPayment(
                                $order,
                                $c,
                                (string) ($data['TXNID'] ?? $match['transactionId'] ?? '')
                            );
                            if (is_array($detail)) {
                                foreach (['vpa', 'name', 'utr', 'collectionMode', 'transactionId'] as $key) {
                                    if (($detail[$key] ?? '') !== '') {
                                        $match[$key] = $detail[$key];
                                    }
                                }
                                if (! empty($detail['additionalInfo']) && is_array($detail['additionalInfo'])) {
                                    $match['additionalInfo'] = $detail['additionalInfo'];
                                }
                            }
                        } catch (\Throwable) {
                            // Keep securegw match; VPA may stay empty.
                        }
                    }
                } elseif (! empty($c['cookie'])) {
                    try {
                        $match = app(PaytmBusinessService::class)->match($order, $c);
                    } catch (\Throwable) {
                        $match = null;
                    }
                }
                break;
            case 'phonepe':
                $data = $this->phonepe->transactions($gateway);
                foreach (data_get($data, 'data.results', []) as $row) {
                    if (($row['merchantTransactionId'] ?? '') === $order->byteTransactionId && in_array($row['payResponseCode'] ?? '', ['SUCCESS', 'PAYMENT_SUCCESS', 'COMPLETED'], true)) {
                        $match = ['utr' => $row['utr'] ?? '', 'amount' => isset($row['amount']) && ctype_digit((string) $row['amount']) ? Money::decimal((int) $row['amount']) : null, 'transactionId' => $row['transactionId'] ?? null, 'vpa' => $row['vpa'] ?? null, 'name' => data_get($row, 'customerDetails.userName')];
                        break;
                    }
                }
                break;
            case 'hdfc':
                $data = $this->hdfc->transactions($gateway);
                foreach ($data['transactionParams'] ?? [] as $row) {
                    if ((string) ($row['status'] ?? '') === '3' && ($row['description'] ?? '') === $order->description) {
                        $match = ['utr' => $row['issuerRefNo'] ?? $row['utr'] ?? '', 'amount' => $row['amount'] ?? $row['txnAmount'] ?? null, 'transactionId' => $row['txnid'] ?? null, 'vpa' => $row['payerVpa'] ?? null];
                        break;
                    }
                }
                break;
            case 'bharatpe':
                $bharatpe = app(\App\Services\Payments\BharatPeService::class);
                $data = $this->services->bharatpe($c);
                if (($data['status'] ?? false) !== true && ! empty($c['refresh_token'])) {
                    $fresh = $bharatpe->refresh($c);
                    if (($fresh['token'] ?? '') !== ($c['token'] ?? '')) {
                        $gateway->update(['credentials' => $fresh]);
                        $c = $fresh;
                        $data = $this->services->bharatpe($c);
                    }
                }
                if (($data['status'] ?? false) !== true) break;
                $match = $this->matchBharatPe($order, $c, data_get($data, 'data.transactions', []), $submittedUtr, $bharatpe);
                break;
            case 'googlepay':
                if (! $submittedUtr) return $order;
                $row = DB::table('googlepay_transactions')->where('user_id', $order->user_id)->where('utr', $submittedUtr)->where('paymentTimestamp', '>=', $order->create_date->timestamp - 60)->first();
                if ($row) $match = ['utr' => $row->utr, 'amount' => $row->amount, 'name' => $row->customer_name];
                break;
            case 'freecharge':
                // Same miniapi.in/api/fc/trans check used by payment6/payment_status.php.
                $data = $this->freecharge->transactions($gateway, $order);
                if (($data['status'] ?? false) === true && (int) ($data['respcode'] ?? 0) === 200) {
                    $match = ['utr' => $data['utr'] ?? $data['UTR'] ?? 'FC-'.$reference, 'amount' => $data['amount'] ?? $order->amount];
                }
                break;
            case 'sbi':
                $data = $this->services->sbi('GetLast7Transaction', ['MerchantID' => $c['username'], 'TID' => $c['terminal'], 'GUID' => $c['session'], 'UserName' => $c['username'], 'lang' => 'en']);
                foreach (data_get($data, 'Result.0.Values', []) as $row) {
                    if (($row['Invoice_Number'] ?? '') === $reference && ($row['Transaction_Status'] ?? '') === 'Paid') {
                        $match = ['utr' => $row['RRN'] ?? '', 'amount' => $row['Amount'] ?? $row['Transaction_Amount'] ?? $row['amount'] ?? null];
                        break;
                    }
                }
                break;
            case 'mobikwik':
                if (! $submittedUtr) return $order;
                $data = $this->services->mobikwik($c);
                foreach (data_get($data, 'data.historyData', []) as $row) {
                    if ((string) ($row['rrn'] ?? '') === $submittedUtr && ($row['status'] ?? '') === 'success' && ($row['mode'] ?? '') === 'credit') {
                        $match = ['utr' => $submittedUtr, 'amount' => $row['amount'] ?? null];
                        break;
                    }
                }
                break;
        }
        if ($match) {
            try { $sameAmount = Money::paise((string) ($match['amount'] ?? '')) === Money::paise($order->amount); }
            catch (\InvalidArgumentException) { $sameAmount = false; }
            if (! $sameAmount) throw ValidationException::withMessages(['payment' => 'The payment amount is missing or does not match this order.']);
            return $this->orders->complete($order, (string) $match['utr'], $gateway->provider, $match);
        }
        return $order;
    }

    /** Match a BharatPe QR credit by UTR when given, otherwise by amount and time. */
    private function matchBharatPe(Order $order, array $credentials, mixed $rows, ?string $submittedUtr, \App\Services\Payments\BharatPeService $bharatpe): ?array
    {
        if (! is_array($rows)) {
            return null;
        }
        $createdMs = ($order->create_date?->getTimestamp() ?? 0) * 1000;
        $candidates = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (($row['type'] ?? '') !== 'PAYMENT_RECV' || strtoupper((string) ($row['status'] ?? '')) !== 'SUCCESS') {
                continue;
            }
            $utr = trim((string) ($row['bankReferenceNo'] ?? ''));
            if ($utr === '') {
                continue;
            }
            if ($submittedUtr && $utr !== $submittedUtr) {
                continue;
            }
            try {
                if (Money::paiseLoose($row['amount'] ?? null) !== Money::paiseLoose($order->amount)) {
                    continue;
                }
            } catch (\InvalidArgumentException) {
                continue;
            }
            $paidAt = (int) ($row['paymentTimestamp'] ?? 0);
            if ($createdMs > 0 && $paidAt > 0 && $paidAt < ($createdMs - 120000)) {
                continue;
            }
            if (Order::query()->where('utr', $utr)->exists() || DB::table('payment_receipts')->where('utr', $utr)->exists()) {
                continue;
            }
            $candidates[] = $row;
        }
        if ($candidates === []) {
            return null;
        }
        usort($candidates, fn (array $a, array $b) => ((int) ($a['paymentTimestamp'] ?? 0)) <=> ((int) ($b['paymentTimestamp'] ?? 0)));
        $row = $candidates[0];
        $detail = [];
        if (! empty($row['id'])) {
            $detail = $bharatpe->transactionDetail($credentials, $row['id']);
        }
        $payerVpa = trim((string) ($detail['payerVpa'] ?? $row['payerVpa'] ?? ''));
        $payerName = trim((string) ($detail['payerName'] ?? $row['payerName'] ?? ''));

        return [
            'utr' => (string) $row['bankReferenceNo'],
            'amount' => $row['amount'] ?? null,
            'transactionId' => $row['id'] ?? $row['bankReferenceNo'],
            'collectionMode' => $detail['payerHandle'] ?? $row['payerHandle'] ?? 'BHARATPE',
            'vpa' => str_contains($payerVpa, '@') ? $payerVpa : '',
            'name' => $payerName,
        ];
    }

    /** Prefer a real payer UPI (contains @); ignore merchant/payee fields. */
    private function paytmPayerVpa(array $data): string
    {
        foreach (['vpa', 'VPA', 'payerVpa', 'payerVPA', 'payer_vpa', 'PAYER_VPA', 'upiId', 'upiID', 'upi_id', 'virtualPaymentAddr'] as $key) {
            $value = trim((string) ($data[$key] ?? ''));
            if ($value !== '' && str_contains($value, '@')) {
                return $value;
            }
        }

        return '';
    }
}
