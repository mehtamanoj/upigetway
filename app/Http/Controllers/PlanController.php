<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Services\PaymentVerifier;
use App\Services\PlanService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    public function __construct(private PlanService $plans) {}

    public function index(Request $request)
    {
        $groups = Plan::active()->orderBy('amount')->orderBy('id')->get()
            ->sortBy(fn (Plan $plan) => $plan->days())->groupBy(fn (Plan $plan) => $plan->group());

        return view('plans.index', ['groups' => $groups, 'payment' => $this->openPayment($request)]);
    }

    public function subscription(Request $request)
    {
        $user = $request->user();
        $this->plans->syncPending($user->id);
        $user->refresh();

        return view('plans.subscription', [
            'user' => $user,
            'renewal' => $user->plan_id ? Plan::active()->find($user->plan_id) : null,
            'purchases' => PlanPurchase::with('order')->where('user_id', $user->id)->latest('id')->paginate(10),
            'used' => $user->qr_limit !== null ? (int) $user->qr_used : $user->orders()->count(),
            'payment' => $this->openPayment($request),
        ]);
    }

    public function buy(Request $request, Plan $plan)
    {
        abort_if($request->user()->isAdmin(), 403);
        abort_unless($plan->status === 'Active', 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:1,'.PlanService::MAX_QUANTITY]]);
        $purchase = $this->plans->purchase($request->user(), $plan, (int) $data['quantity']);
        $page = $request->input('from') === 'subscription' ? 'plans.subscription' : 'plans.index';

        return redirect()->route($page, ['pay' => $purchase->id]);
    }

    public function status(Request $request, PlanPurchase $purchase, PaymentVerifier $verifier)
    {
        abort_unless((int) $purchase->user_id === (int) $request->user()->id, 404);
        $order = $purchase->order()->with(['gateway', 'link'])->first();
        if ($order && $order->status === 'PENDING' && $order->gateway && $order->link && ! $order->link->expired()) {
            $ready = $order->gateway->provider !== 'paytm' || (time() - ($order->create_date?->getTimestamp() ?? 0)) >= 15;
            if ($ready) {
                try {
                    $verifier->verify($order, $order->submitted_utr);
                } catch (\Throwable) {
                }
            }
        }
        $this->plans->sync($purchase);

        return response()->json(['status' => $purchase->status])->header('Cache-Control', 'no-store');
    }

    public function utr(Request $request, PlanPurchase $purchase, PaymentVerifier $verifier)
    {
        abort_unless((int) $purchase->user_id === (int) $request->user()->id, 404);
        $data = $request->validate(['utr' => ['required', 'digits:12']], ['utr.digits' => 'Enter the 12-digit UTR number.']);
        $order = $purchase->order()->with('gateway')->firstOrFail();
        if ($purchase->status === 'PENDING' && $order->status === 'PENDING') {
            $order->update(['submitted_utr' => $data['utr']]);
            try {
                $verifier->verify($order, $data['utr']);
            } catch (\Throwable) {
            }
        }
        $this->plans->sync($purchase);

        return redirect()->route('plans.subscription')->with('success', match ($purchase->status) {
            'SUCCESS' => 'Payment confirmed. Your plan is active.',
            'FAILURE' => 'This payment is closed. Please contact support if you have paid.',
            default => 'UTR received. Your plan will be activated once the payment is confirmed.',
        });
    }

    private function openPayment(Request $request): ?PlanPurchase
    {
        $id = (int) $request->query('pay');
        if (! $id) {
            return null;
        }
        $purchase = PlanPurchase::with('order.link')->where('user_id', $request->user()->id)->find($id);
        if (! $purchase || $this->plans->sync($purchase)->status !== 'PENDING' || ! $purchase->order?->link || $purchase->order->link->expired()) {
            return null;
        }

        return $purchase;
    }

    public function admin()
    {
        $this->plans->syncPending();

        return view('admin.plans', [
            'plans' => Plan::orderBy('amount')->orderBy('id')->get()->sortBy(fn (Plan $plan) => $plan->days())->values(),
            'collectors' => $this->plans->collectors(),
            'collector' => $this->plans->selectedCollector(),
            'purchases' => PlanPurchase::with(['user', 'order'])->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $plan = Plan::create($this->planData($request) + ['date' => now()]);
        Audit::record('plan.created', 'Created plan '.$plan->plan_name);

        return back()->with('success', 'Plan added.');
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->planData($request));
        Audit::record('plan.updated', 'Updated plan '.$plan->plan_name);

        return back()->with('success', 'Plan saved.');
    }

    public function destroy(Plan $plan)
    {
        $plan->delete();
        Audit::record('plan.deleted', 'Deleted plan '.$plan->plan_name);

        return back()->with('success', 'Plan deleted.');
    }

    public function collector(Request $request)
    {
        $data = $request->validate(['gateway_id' => ['nullable', 'integer', Rule::in($this->plans->collectors()->pluck('id')->all())]]);
        $this->plans->selectCollector(isset($data['gateway_id']) ? (int) $data['gateway_id'] : null);

        return back()->with('success', 'Plan payment account saved.');
    }

    public function review(Request $request, PlanPurchase $purchase)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'utr' => ['required_if:action,approve', 'nullable', 'regex:/^[A-Za-z0-9_-]{6,64}$/D'],
        ]);
        if ($data['action'] === 'approve') {
            $this->plans->approve($purchase, $data['utr']);
        } else {
            $this->plans->reject($purchase);
        }
        Audit::record('plan.reviewed', 'Plan payment #'.$purchase->id.': '.$data['action']);

        return back()->with('success', $data['action'] === 'approve' ? 'Plan activated.' : 'Plan payment rejected.');
    }

    private function planData(Request $request): array
    {
        $data = $request->validate([
            'plan_name' => ['required', 'string', 'max:100'],
            'amount' => Money::rules(),
            'expiry' => ['required', 'integer', 'between:1,3650'],
            'qr_requests' => ['required', 'integer', 'between:1,100000000'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
            'icon' => ['required', Rule::in(Plan::ICONS)],
        ]);
        if (Money::paise((string) $data['amount']) * PlanService::MAX_QUANTITY > 999999999999) {
            throw ValidationException::withMessages(['amount' => 'Plan amount is too large.']);
        }
        foreach (array_keys(Plan::FEATURES) as $feature) {
            $data[$feature] = $request->boolean('features.'.$feature) ? 1 : 0;
        }

        return $data + ['recommended' => $request->boolean('recommended')];
    }
}
