<?php
namespace App\Http\Controllers;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $admin = $request->user()->isAdmin();
        $orders = $admin ? Order::query() : $request->user()->orders();
        $total = (clone $orders)->count();
        $successCount = (clone $orders)->where('status', 'SUCCESS')->count();
        $todaySuccess = (clone $orders)->where('status', 'SUCCESS')->whereDate('create_date', today());
        $todayPending = (clone $orders)->where('status', 'PENDING')->whereDate('create_date', today());
        $chart = $this->successAmountChart($orders);

        return view('dashboard', [
            'admin' => $admin,
            'merchants' => $admin ? User::where('role', 'User')->count() : null,
            'openTickets' => $admin ? DB::table('support_tickets')->where('status', 'Open')->count() : null,
            'pendingPayouts' => $admin ? DB::table('payout_requests')->where('status', 'Pending')->count() : null,
            'successRate' => $admin && $total > 0 ? round($successCount / $total * 100, 1) : 0,
            'todayPaid' => (clone $todaySuccess)->sum('amount'),
            'todayPaidCount' => (clone $todaySuccess)->count(),
            'todayPending' => (clone $todayPending)->sum('amount'),
            'todayPendingCount' => (clone $todayPending)->count(),
            'todayFailed' => $admin ? (clone $orders)->where('status', 'FAILURE')->whereDate('create_date', today())->sum('amount') : null,
            'total' => $total,
            'successCount' => $successCount,
            'paid' => (clone $orders)->where('status', 'SUCCESS')->sum('amount'),
            'pending' => (clone $orders)->where('status', 'PENDING')->sum('amount'),
            'today' => (clone $todaySuccess)->sum('amount'),
            'orders' => (clone $orders)->with('user')->latest('id')->limit(10)->get(),
            'todayOrders' => (clone $orders)->with('user')->whereDate('create_date', today())->latest('id')->limit(10)->get(),
            'connectedMerchantCount' => $admin ? null : $request->user()->gateways()->count(),
            'announcements' => DB::table('announcements')->latest('id')->limit(3)->get(),
            'chartLabels' => $chart['labels'],
            'chartValues' => $chart['values'],
        ]);
    }

    /** Daily SUCCESS amount totals for the last 30 days (zeros filled). */
    private function successAmountChart($orders): array
    {
        $from = now()->subDays(29)->startOfDay();
        $rows = (clone $orders)
            ->where('status', 'SUCCESS')
            ->where('create_date', '>=', $from)
            ->selectRaw('DATE(create_date) as day, SUM(amount) as total')
            ->groupBy(DB::raw('DATE(create_date)'))
            ->orderBy(DB::raw('DATE(create_date)'))
            ->pluck('total', 'day');

        $labels = [];
        $values = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels[] = $date->format('d-M');
            $values[] = round((float) ($rows[$date->toDateString()] ?? 0), 2);
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
