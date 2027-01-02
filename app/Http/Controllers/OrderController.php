<?php
namespace App\Http\Controllers;

use App\Models\GatewayConnection;
use App\Models\Order;
use App\Services\MerchantSchedule;
use App\Services\OrderService;
use App\Services\PaymentVerifier;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public static function rules(): array
    {
        return ['order_id' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_.-]+$/D'], 'amount' => Money::rules(),
            'customer_mobile' => ['required', 'digits:10'], 'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'redirect_url' => ['nullable', 'url:http,https', 'max:2048'], 'remark1' => ['nullable', 'string', 'max:255'], 'remark2' => ['nullable', 'string', 'max:1000'],
            'udf1' => ['nullable', 'string', 'max:25'], 'udf2' => ['nullable', 'string', 'max:25'], 'udf3' => ['nullable', 'string', 'max:25'],
            'route' => ['nullable', Rule::in(array_keys(config('payments.providers')))], 'gateway_id' => ['nullable', 'integer'], 'expiry_seconds' => ['nullable', 'integer', 'between:60,604800']];
    }

    public function index(Request $request)
    {
        foreach (['from', 'to'] as $key) {
            if ($request->filled($key)) {
                $request->merge([$key => $this->normalizeReportDate((string) $request->input($key))]);
            }
        }
        if (! $request->exists('from') && ! $request->exists('to')) {
            $request->merge([
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
            ]);
        }

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['PENDING', 'SUCCESS', 'FAILURE'])],
            'filter_by' => ['nullable', Rule::in(['amount', 'order_id', 'utr', 'mobile'])],
            'q' => ['nullable', 'string', 'max:100'],
            'amount' => ['nullable', 'string', 'max:100'],
            'client_txn_id' => ['nullable', 'string', 'max:100'],
            'p_info' => ['nullable', 'string', 'max:255'],
            'merchant_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = Order::query()->select('orders.*');
        if (! $request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }
        $query->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('create_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('create_date', '<=', $v))
            ->when(trim((string) ($filters['amount'] ?? '')), fn ($q, $v) => $q->where('amount', number_format((float) $v, 2, '.', '')))
            ->when(trim((string) ($filters['client_txn_id'] ?? '')), fn ($q, $v) => $q->where('order_id', 'like', '%'.$v.'%'))
            ->when(trim((string) ($filters['p_info'] ?? '')), fn ($q, $v) => $q->where('remark1', 'like', '%'.$v.'%'))
            ->when($filters['merchant_id'] ?? null, fn ($q, $v) => $q->where('gateway_id', $v));

        $filterBy = $filters['filter_by'] ?? null;
        $value = trim((string) ($filters['q'] ?? ''));
        if ($filterBy && $value !== '') {
            match ($filterBy) {
                'amount' => $query->where('amount', number_format((float) $value, 2, '.', '')),
                'order_id' => $query->where('order_id', 'like', '%'.$value.'%'),
                'utr' => $query->where('utr', 'like', '%'.$value.'%'),
                'mobile' => $query->where('customer_mobile', 'like', '%'.$value.'%'),
                default => null,
            };
        }

        $query->selectSub(
            DB::table('reports')
                ->select('date')
                ->whereColumn('reports.order_id', 'orders.order_id')
                ->whereColumn('reports.user_id', 'orders.user_id')
                ->orderByDesc('id')
                ->limit(1),
            'update_date'
        );

        if ($request->boolean('export') || $request->input('export') === 'true') {
            return response()->streamDownload(function () use ($query) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Order ID', 'Mobile No.', 'Customer Name', 'Amount', 'UTR', 'Status', 'Created', 'Updated']);
                foreach ($query->orderBy('orders.id')->cursor() as $order) {
                    $values = [
                        $order->order_id,
                        $order->customer_mobile,
                        $order->customer_name,
                        $order->amount,
                        $order->utr,
                        $order->status,
                        $order->create_date,
                        $order->update_date ?: '',
                    ];
                    fputcsv($file, array_map(fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v, $values));
                }
                fclose($file);
            }, 'transactions.csv', ['Content-Type' => 'text/csv']);
        }

        $successQuery = (clone $query)->where('orders.status', 'SUCCESS');
        $merchants = $request->user()->isAdmin()
            ? GatewayConnection::query()->orderBy('id')->get()
            : $request->user()->gateways()->orderBy('id')->get();

        return view('orders.index', [
            'orders' => $query->latest('orders.id')->paginate(20)->withQueryString(),
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'receivedAmount' => (clone $successQuery)->sum('orders.amount'),
            'successCount' => (clone $successQuery)->count(),
            'merchants' => $merchants,
        ]);
    }

    private function normalizeReportDate(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $value, $parts) && checkdate((int) $parts[2], (int) $parts[1], (int) $parts[3])) {
            return $parts[3].'-'.$parts[2].'-'.$parts[1];
        }

        return $value;
    }

    public function links(Request $request)
    {
        return view('orders.links', [
            'orders' => $request->user()->orders()->with('link')->latest('id')->paginate(15),
            'gateways' => $request->user()->gateways()->where('enabled', true)->orderBy('min_amount')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, OrderService $service)
    {
        $request->merge(['order_id' => $request->input('order_id') ?: 'LINK-'.Str::upper(Str::random(16))]);
        $order = $service->create($request->user(), $request->validate(self::rules()));
        return back()->with('payment_url', route('checkout', $order->link->link_token))->with('success', 'Payment link created.');
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 404);
        $order->load(['link', 'webhookDelivery', 'gateway']);
        $report = DB::table('reports')->where('order_id', $order->order_id)->where('user_id', $order->user_id)->orderByDesc('id')->first();
        $share = $order->gatewayShare();
        $gatewayData = [
            'Status' => $order->status,
            'Amount' => $order->amount,
            'UTR' => $order->utr,
            'Service' => $order->method,
            'Payee VPA' => $order->payee_vpa,
            'Customer UPI ID' => $share['virtualPaymentAddr'] ?? '',
            'Customer name' => ($share['customerName'] ?? '') !== '' ? $share['customerName'] : $order->customer_name,
            'Customer mobile' => $order->customer_mobile,
            'Collection mode' => $share['collectionMode'] ?? '',
            'Gateway reference' => $order->gateway_txn,
            'Paytm reference' => $order->paytm_txn_ref,
            'Byte transaction ID' => $order->byteTransactionId,
            'HDFC transaction ID' => $order->HDFC_TXNID,
            'Description' => $order->description,
            'Remark 1' => $order->remark1,
            'Remark 2' => $order->remark2,
        ];
        if (! empty($share['additionalInfo']) && is_array($share['additionalInfo'])) {
            $gatewayData['additionalInfo'] = json_encode($share['additionalInfo'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        if ($report) {
            foreach ((array) $report as $key => $value) {
                if (in_array($key, ['id', 'user_id', 'user_token', 'vpa', 'user_name', 'paymentApp', 'additional_info'], true)) {
                    continue;
                }
                $gatewayData[$key] = $value;
            }
            $reportVpa = trim((string) ($report->vpa ?? ''));
            if ($reportVpa !== '' && str_contains($reportVpa, '@')) {
                $gatewayData['Customer UPI ID'] = $reportVpa;
            }
            if (trim((string) ($report->user_name ?? '')) !== '') {
                $gatewayData['Customer name'] = $report->user_name;
            }
            if (trim((string) ($report->paymentApp ?? '')) !== '') {
                $gatewayData['Collection mode'] = $report->paymentApp;
            }
        }

        return view('orders.show', compact('order', 'gatewayData'));
    }

    public function update(Request $request, Order $order, OrderService $service, MerchantSchedule $schedule)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 404);
        abort_unless($order->status === 'PENDING', 404);
        $data = $request->validate(['status' => ['required', Rule::in(['SUCCESS', 'FAILURE'])], 'utr' => ['required_if:status,SUCCESS', 'nullable', 'regex:/^[A-Za-z0-9_-]{6,64}$/D']]);
        if ($data['status'] === 'SUCCESS') {
            $service->complete($order, $data['utr'], 'manual');
        } else {
            Order::whereKey($order->id)->where('status', 'PENDING')->update(['status' => 'FAILURE']);
            DB::table('webhook_deliveries')->updateOrInsert(['order_id' => $order->id], ['delivered_at' => null, 'attempts' => 0, 'last_error' => null, 'next_attempt_at' => null, 'updated_at' => now(), 'created_at' => now()]);
        }
        $order->refresh();
        $sent = $schedule->sendOrderWebhook($order);
        Audit::record('order.reviewed', 'Order #'.$order->id.' set to '.$order->status, $order->user_id);
        if ($sent) return back()->with('success', 'Order updated and callback sent.');
        $error = $order->webhookDelivery()->value('last_error') ?: 'The callback was not accepted.';

        return back()->withErrors(['callback' => 'Order saved as '.$order->status.'. Callback failed. '.$error]);
    }

    public function verify(Request $request, Order $order, PaymentVerifier $verifier)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 404);
        $data = $request->validate(['utr' => ['nullable', 'regex:/^\d{12}$/D']]);
        $result = $verifier->verify($order, $data['utr'] ?? $order->submitted_utr);
        return back()->with('success', 'Payment status: '.$result->status);
    }
}
