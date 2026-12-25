<?php
namespace App\Http\Controllers;

use App\Models\GatewayConnection;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentReportController extends Controller
{
    public function index(Request $request)
    {
        $today = today()->toDateString();
        $admin = $request->user()->isAdmin();
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in(['PENDING', 'SUCCESS', 'FAILURE'])],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'merchant' => ['nullable', 'integer'],
        ]);
        $from = $filters['from'] ?? $today;
        $to = $filters['to'] ?? $today;

        $merchants = $admin
            ? GatewayConnection::query()->with('user')->orderBy('id')->get()
            : $request->user()->gateways()->orderBy('id')->get();

        $merchantIds = $merchants->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (! empty($filters['merchant']) && ! in_array((int) $filters['merchant'], $merchantIds, true)) {
            abort(404);
        }

        $orders = $admin ? Order::query() : $request->user()->orders();

        $base = (clone $orders)
            ->whereDate('create_date', '>=', $from)
            ->whereDate('create_date', '<=', $to)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when(array_key_exists('amount', $filters) && $filters['amount'] !== null && $filters['amount'] !== '', function ($q) use ($filters) {
                $q->where('amount', number_format((float) $filters['amount'], 2, '.', ''));
            })
            ->when($filters['merchant'] ?? null, fn ($q, $v) => $q->where('gateway_id', (int) $v));

        $totals = [
            'success_amount' => (clone $base)->where('status', 'SUCCESS')->sum('amount'),
            'success_count' => (clone $base)->where('status', 'SUCCESS')->count(),
            'pending_amount' => (clone $base)->where('status', 'PENDING')->sum('amount'),
            'pending_count' => (clone $base)->where('status', 'PENDING')->count(),
            'failure_amount' => (clone $base)->where('status', 'FAILURE')->sum('amount'),
            'failure_count' => (clone $base)->where('status', 'FAILURE')->count(),
        ];

        $list = (clone $base)
            ->select('orders.*')
            ->with('gateway')
            ->selectSub(
                DB::table('reports')
                    ->select('date')
                    ->whereColumn('reports.order_id', 'orders.order_id')
                    ->whereColumn('reports.user_id', 'orders.user_id')
                    ->orderByDesc('id')
                    ->limit(1),
                'update_date'
            )
            ->selectSub(
                DB::table('reports')
                    ->select('vpa')
                    ->whereColumn('reports.order_id', 'orders.order_id')
                    ->whereColumn('reports.user_id', 'orders.user_id')
                    ->orderByDesc('id')
                    ->limit(1),
                'customer_vpa'
            )
            ->selectSub(
                DB::table('reports')
                    ->select('user_name')
                    ->whereColumn('reports.order_id', 'orders.order_id')
                    ->whereColumn('reports.user_id', 'orders.user_id')
                    ->orderByDesc('id')
                    ->limit(1),
                'report_customer_name'
            )
            ->latest('orders.id')
            ->paginate(20)
            ->withQueryString();

        return view('payments.report', [
            'from' => $from,
            'to' => $to,
            'status' => $filters['status'] ?? '',
            'amount' => $filters['amount'] ?? '',
            'merchant' => $filters['merchant'] ?? '',
            'merchants' => $merchants,
            'totals' => $totals,
            'orders' => $list,
            'admin' => $admin,
        ]);
    }
}
