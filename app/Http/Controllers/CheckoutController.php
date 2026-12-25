<?php
namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Models\Order;
use App\Services\PaymentVerifier;
use App\Services\Payments\BharatPeService;
use App\Services\Payments\HdfcService;
use App\Support\UpiIntent;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CheckoutController extends Controller
{
    private function link(string $token): PaymentLink
    {
        $link = PaymentLink::with(['order.user', 'order.gateway'])->where('link_token', $token)->firstOrFail();
        abort_unless($link->order, 404);
        abort_if($link->order->status === 'PENDING' && $link->expired(), 410, 'This payment link has expired.');
        abort_if($link->order->user->acc_ban === 'on', 403, 'This merchant is unavailable.');
        return $link;
    }

    public function show(string $token)
    {
        $link = $this->link($token);
        $order = $link->order;
        $payeeName = $this->payeeName($order);
        $amountLabel = $this->amountLabel($order);
        $redirectUrl = $this->returnUrl($order);
        $expiresAt = $link->created_at?->copy()->addSeconds((int) $link->expiry_seconds)->getTimestamp();
        $intent = $this->intent($order, $payeeName);
        $provider = (string) ($order->gateway?->provider ?? '');
        $gpayLink = 'tez://upi/pay?'.substr($intent, strlen('upi://pay?'));
        $needsUtr = in_array($provider, ['googlepay', 'mobikwik'], true);
        return response()->view('checkout', compact('link', 'order', 'intent', 'payeeName', 'amountLabel', 'redirectUrl', 'expiresAt', 'provider', 'gpayLink', 'needsUtr'))->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function qr(string $token, HdfcService $hdfc)
    {
        $link = $this->link($token);
        $order = $link->order;
        abort_unless($order->status === 'PENDING', 410);
        if ($order->method === 'HDFC') {
            $qr = Cache::remember('hdfc-qr:'.$order->id, 300, fn () => $hdfc->qr($order));
            $raw = preg_replace('#^data:image/(?:png|jpeg);base64,#', '', $qr);
            $bytes = base64_decode($raw, true);
            abort_unless($bytes && @getimagesizefromstring($bytes), 502, 'HDFC returned an invalid QR image.');
            return response($bytes)->header('Content-Type', 'image/png')->header('Cache-Control', 'no-store');
        }
        $intent = $this->intent($order, $this->payeeName($order));
        $writer = new Writer(new ImageRenderer(new RendererStyle(280), new SvgImageBackEnd));
        return response($writer->writeString($intent))->header('Content-Type', 'image/svg+xml')->header('Cache-Control', 'no-store');
    }

    public function status(string $token, PaymentVerifier $verifier)
    {
        $link = PaymentLink::with(['order.user', 'order.gateway'])->where('link_token', $token)->first();
        if (! $link || ! $link->order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'])->header('Cache-Control', 'no-store');
        }
        $order = $link->order;
        if ($order->user && $order->user->acc_ban === 'on') {
            return response()->json(['status' => 'error', 'message' => 'This merchant is unavailable.'])->header('Cache-Control', 'no-store');
        }
        if ($order->status === 'PENDING' && ! $link->expired() && $order->gateway && $this->mayRemoteVerify($order)) {
            try {
                $order = $verifier->verify($order, $order->submitted_utr);
            } catch (\Throwable) {
                $order->refresh();
            }
        }
        $expired = $order->status === 'PENDING' && $link->expired();

        return response()->json([
            'status' => $order->status,
            'expired' => $expired,
            'redirect_url' => $this->returnUrl($order, $expired ? 'EXPIRED' : $order->status),
            'message' => $expired ? 'This payment link has expired.' : null,
        ])->header('Cache-Control', 'no-store');
    }

    /** Paytm status APIs: wait 15s after QR/order create to cut early polling load. */
    private function mayRemoteVerify(Order $order): bool
    {
        $provider = (string) ($order->gateway?->provider ?? '');
        if ($provider !== 'paytm') {
            return true;
        }
        $created = $order->create_date?->getTimestamp() ?? 0;

        return $created > 0 && (time() - $created) >= 15;
    }

    private function payeeName($order): string
    {
        $name = trim((string) ($order->gateway?->display_name ?? ''));

        return $name !== '' ? $name : (trim((string) ($order->user->company ?: $order->user->name)) ?: 'Merchant');
    }

    private function amountLabel($order): string
    {
        $amount = rtrim(rtrim(number_format((float) $order->payableAmount(), 2, '.', ''), '0'), '.');

        return $amount === '' ? '0' : $amount;
    }

    private function returnUrl($order, ?string $status = null): ?string
    {
        $url = trim((string) ($order->user->redirect_url ?: $order->redirect_url));
        if ($url === '') return null;
        if ($status === null) return $url;

        return $url.(str_contains($url, '?') ? '&' : '?').http_build_query([
            'status' => $status,
            'order_id' => $order->order_id,
        ]);
    }

    private function intent($order, string $payeeName): string
    {
        return 'upi://pay?'.UpiIntent::query($this->payeeVpa($order), [
            'pn' => $payeeName,
            'am' => $this->amountLabel($order),
            'cu' => 'INR',
            'tr' => $order->paytm_txn_ref ?: $order->byteTransactionId,
            'tn' => $order->description,
        ]);
    }

    private function payeeVpa($order): string
    {
        $vpa = trim((string) $order->payee_vpa);
        if (($order->gateway?->provider ?? '') === 'bharatpe' || preg_match('/^bharatpe/i', $vpa)) {
            $normalized = app(BharatPeService::class)->normalizeUpi($vpa);
            if ($normalized !== '') {
                return $normalized;
            }
        }

        return $vpa;
    }

    public function verify(Request $request, string $token, PaymentVerifier $verifier)
    {
        $link = $this->link($token);
        $data = $request->validate(['utr' => ['nullable', 'regex:/^\d{12}$/D']]);
        if (! empty($data['utr']) && $link->order->status === 'PENDING') $link->order->update(['submitted_utr' => $data['utr']]);
        $order = $verifier->verify($link->order, $data['utr'] ?? $link->order->submitted_utr);
        if ($request->expectsJson()) return response()->json(['status' => $order->status]);
        return back()->with('success', $order->status === 'SUCCESS' ? 'Payment confirmed.' : 'Payment has not been confirmed yet. Please check again shortly.');
    }

    public function collect(Request $request, string $token, HdfcService $hdfc)
    {
        $order = $this->link($token)->order;
        abort_unless($order->method === 'HDFC' && $order->status === 'PENDING', 422);
        $data = $request->validate(['vpa' => ['required', 'regex:/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+$/D', 'max:100']]);
        $result = $hdfc->collect($order, $data['vpa']);
        if (strtolower($result['status'] ?? '') !== 'success') return back()->withErrors(['payment' => 'HDFC could not send the collect request.']);
        return back()->with('success', 'Payment request sent. Open your UPI app to approve it.');
    }
}
