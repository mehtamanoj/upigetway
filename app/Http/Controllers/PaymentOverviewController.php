<?php
namespace App\Http\Controllers;

use App\Models\GatewayConnection;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentOverviewController extends Controller
{
    public function index(Request $request)
    {
        $today = today()->toDateString();
        $admin = $request->user()->isAdmin();
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in(['PENDING', 'SUCCESS', 'FAILURE'])],
        ]);
        $from = $filters['from'] ?? $today;
        $to = $filters['to'] ?? $today;
        $status = $filters['status'] ?? 'SUCCESS';

        $merchants = $admin
            ? GatewayConnection::query()->with('user')->orderBy('id')->get()
            : $request->user()->gateways()->orderBy('id')->get();

        $amounts = Order::query()
            ->select('gateway_id', DB::raw('SUM(amount) as total_amount'), DB::raw('COUNT(*) as txn_count'))
            ->when(! $admin, fn ($q) => $q->where('user_id', $request->user()->id))
            ->whereNotNull('gateway_id')
            ->whereDate('create_date', '>=', $from)
            ->whereDate('create_date', '<=', $to)
            ->where('status', $status)
            ->groupBy('gateway_id')
            ->get()
            ->keyBy('gateway_id');

        $rows = $merchants->map(function (GatewayConnection $merchant) use ($amounts) {
            $stats = $amounts->get($merchant->id);

            return (object) [
                'id' => $merchant->id,
                'name' => trim((string) ($merchant->display_name ?: 'No name set')),
                'mobile' => $merchant->phone ?: '—',
                'vpa' => $merchant->upi_id ?: '—',
                'enabled' => (bool) $merchant->enabled,
                'amount' => (float) ($stats->total_amount ?? 0),
                'txn_count' => (int) ($stats->txn_count ?? 0),
                'agent' => $merchant->user->name ?? null,
            ];
        })->values();

        return view('payments.overview', [
            'from' => $from,
            'to' => $to,
            'status' => $status,
            'rows' => $rows,
            'totalCollected' => $rows->sum('amount'),
            'totalTransactions' => $rows->sum('txn_count'),
            'admin' => $admin,
        ]);
    }
}
